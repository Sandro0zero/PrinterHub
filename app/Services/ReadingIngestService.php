<?php

namespace App\Services;

use App\Models\Printer;
use App\Models\Site;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReadingIngestService
{
    public function __construct(
        private UsageCalculator $calculator,
        private MeterReadingRetention $retention,
    )
    {
    }

    /**
     * Proses satu payload agent secara atomik.
     * Mengembalikan null bila payload_id sudah pernah masuk (controller membalas 409).
     *
     * @return array{printers:int, readings_created:int, readings_updated:int, readings_skipped:int}|null
     */
    public function ingest(Site $site, array $data): ?array
    {
        return DB::transaction(function () use ($site, $data) {
            // insertOrIgnore atomik: dua request kembar tidak bisa lolos bersamaan.
            $inserted = DB::table('ingested_payloads')->insertOrIgnore([
                'site_id' => $site->id,
                'payload_id' => $data['payload_id'],
                'received_at' => now(),
            ]);

            if ($inserted === 0) {
                return null;
            }

            $stats = ['printers' => 0, 'readings_created' => 0, 'readings_updated' => 0, 'readings_skipped' => 0];

            foreach ($data['printers'] ?? [] as $row) {
                $printer = $this->upsertPrinter($site, $row);
                $stats['printers']++;

                if (($row['status'] ?? 'offline') !== 'online') {
                    $this->retention->keepOnePerDay($printer);
                    continue; // rapikan riwayat lama tanpa membuat snapshot meter baru
                }

                $result = $this->storeReading($printer, $row);
                if ($result === 'created') {
                    $stats['readings_created']++;
                } elseif ($result === 'updated') {
                    $stats['readings_updated']++;
                } elseif ($result === 'skipped') {
                    $stats['readings_skipped']++;
                }
            }

            // Payload kosong tetap berfungsi sebagai heartbeat agent.
            $site->forceFill([
                'last_seen_at' => now(),
                'agent_version' => $data['agent']['version'] ?? $site->agent_version,
                'agent_hostname' => $data['agent']['hostname'] ?? $site->agent_hostname,
            ])->save();

            return $stats;
        });
    }

    private function upsertPrinter(Site $site, array $row): Printer
    {
        $polledAt = $this->time($row['polled_at']);

        $printer = Printer::query()->where('serial_number', $row['serial'])->lockForUpdate()->first()
            ?? new Printer(['serial_number' => $row['serial']]);
        $wasColor = (bool) $printer->is_color;
        // Antrean agent bisa tiba tidak berurutan. Snapshot lama tidak boleh
        // mengubah status maupun metadata printer yang sudah diperbarui.
        if (! $printer->status_checked_at || $polledAt->gte($printer->status_checked_at)) {
            $printer->site_id = $site->id;
            $printer->short_serial = $row['short_serial'] ?? $printer->short_serial;
            $printer->ip_address = $row['ip'] ?? $printer->ip_address;
            $printer->model = ($row['model'] ?? '') !== '' ? $row['model'] : $printer->model;
            $printer->is_color = array_key_exists('is_color', $row)
                ? (bool) $row['is_color']
                : ($printer->is_color || $this->hasColorSupplies($row['supplies'] ?? []));
            $printer->status = $row['status'];
            $printer->status_checked_at = $polledAt;
            $printer->last_error = $row['status'] === 'online' ? null : ($row['error'] ?? null);
        }

        if ($row['status'] === 'online') {
            if (! $printer->last_online_at || $polledAt->gt($printer->last_online_at)) {
                $printer->last_online_at = $polledAt;
            }
        } elseif (! $printer->last_online_at && ! empty($row['last_seen_at'])) {
            $printer->last_online_at = $this->time($row['last_seen_at']);
        }

        $printer->save();

        if (! $wasColor && $printer->is_color) {
            $this->clearUnsplitColorReadings($printer);
        }

        return $printer;
    }

    /** Jangan biarkan total-only snapshots lama terbaca sebagai B/W setelah model dikenali sebagai warna. */
    private function clearUnsplitColorReadings(Printer $printer): void
    {
        $labels = config('printerhub.labels');
        $blackLabels = $labels['black'] ?? [];
        $colorLabels = $labels['color'] ?? [];
        $totalLabels = $labels['total'] ?? [];

        $printer->readings()->orderBy('id')->chunkById(200, function ($readings) use ($blackLabels, $colorLabels, $totalLabels) {
            foreach ($readings as $reading) {
                $raw = $reading->raw ?? [];
                $rows = $raw['billing'] ?? $raw['counters'] ?? [];
                $labelsInReading = collect($rows)->pluck('label')
                    ->map(fn ($label) => mb_strtolower(trim((string) $label)));
                $hasSplit = $labelsInReading->intersect([...$blackLabels, ...$colorLabels])->isNotEmpty();
                $hasTotal = $labelsInReading->intersect($totalLabels)->isNotEmpty();

                if ($hasTotal && ! $hasSplit && ($reading->bw_impressions !== null || $reading->color_impressions !== null)) {
                    $reading->forceFill(['bw_impressions' => null, 'color_impressions' => null])->save();
                }
            }
        });
    }

    /** Infer printer warna dari toner C/M/Y yang berhasil dibaca agent. */
    private function hasColorSupplies(array $supplies): bool
    {
        foreach ($supplies as $supply) {
            $color = strtoupper((string) ($supply['color'] ?? ''));
            $name = mb_strtolower((string) ($supply['name'] ?? ''));
            if (in_array($color, ['C', 'M', 'Y'], true)
                || preg_match('/\b(cyan|magenta|yellow)\b/u', $name)) {
                return true;
            }
        }

        return false;
    }

    /** Simpan satu snapshot meter terbaru per printer per hari. */
    private function storeReading(Printer $printer, array $row): ?string
    {
        $billing = $row['billing'] ?? [];
        $counterRows = $row['counters'] ?? [];

        if (empty($billing) && empty($counterRows) && empty($row['supplies'])) {
            return null;
        }

        // Beberapa agent mengirim meter di counters[] ketika billing[] tidak tersedia.
        $counters = $this->calculator->extractCounters(
            ! empty($billing) ? $billing : $counterRows,
            $printer->is_color,
        );
        $readAt = $this->time($row['polled_at']);
        $dailyReading = $printer->readings()
            ->whereDate('read_at', $readAt->toDateString())
            ->orderByDesc('read_at')
            ->lockForUpdate()
            ->first();

        // Laporan retry/terlambat tidak boleh mengganti snapshot yang lebih baru pada hari itu.
        if ($dailyReading && $readAt->lte($dailyReading->read_at)) {
            $this->retention->keepOnePerDay($printer);
            return 'skipped';
        }

        $attributes = [
            'read_at' => $readAt,
            'total_impressions' => $counters['total'] ?? null,
            'bw_impressions' => $counters['bw'] ?? null,
            'color_impressions' => $counters['color'] ?? null,
            'supplies' => $row['supplies'] ?? [],
            // Simpan snapshot yang tervalidasi apa adanya untuk pemeriksaan admin.
            'raw' => $row,
        ];

        if ($dailyReading) {
            $dailyReading->fill($attributes)->save();
            $result = 'updated';
        } else {
            $printer->readings()->create($attributes);
            $result = 'created';
        }

        // Ringkas juga riwayat 5-menit yang sudah tersimpan sebelum kebijakan ini.
        $this->retention->keepOnePerDay($printer);

        return $result;
    }

    /** Agent mengirim UTC ("...Z"); simpan dalam timezone aplikasi agar konsisten dengan kolom datetime. */
    private function time(string $value): Carbon
    {
        return Carbon::parse($value)->setTimezone(config('app.timezone'))->micro(0);
    }
}

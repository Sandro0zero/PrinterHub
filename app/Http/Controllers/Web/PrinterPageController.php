<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Printer;
use App\Models\Site;
use App\Services\UsageCalculator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrinterPageController extends Controller
{
    /** Daftar printer + ringkasan + filter (admin & teknisi). */
    public function index(Request $request)
    {
        $all = Printer::with(['site', 'latestReading'])->orderBy('site_id')->orderBy('model')->get();
        $low = config('printerhub.low_toner_pct');

        $isLow = fn (Printer $p) => ($t = $p->latestReading?->lowestToner()) !== null && $t <= $low;

        $stats = [
            'total' => $all->count(),
            'online' => $all->where('is_online', true)->count(),
            'offline' => $all->where('is_online', false)->count(),
            'low_toner' => $all->filter($isLow)->count(),
        ];

        $printers = $this->applyFilters($all, $request);

        return view('printers.index', [
            'printers' => $printers,
            'stats' => $stats,
            'sites' => Site::orderBy('name')->get(['id', 'name']),
            'lowPct' => $low,
        ]);
    }

    /**
     * Beranda teknisi: hanya printer yang butuh ditangani (offline, toner rendah, data basi).
     * Urutan: offline, toner rendah, lalu data basi.
     */
    public function attention(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:offline,low,stale'],
            'site' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $low = config('printerhub.low_toner_pct');
        $order = ['offline', 'low', 'stale'];
        $all = Printer::with(['site', 'latestReading'])->get();

        $items = $all->map(function (Printer $p) use ($low, $order) {
            $toner = $p->latestReading?->lowestToner();
            $reasons = [];
            if ($p->status !== 'online') {
                $reasons[] = 'offline';
            } elseif ($p->is_stale) {
                $reasons[] = 'stale';
            }
            if ($toner !== null && $toner <= $low) {
                $reasons[] = 'low';
            }
            $rank = $reasons === [] ? null : min(array_map(fn ($r) => array_search($r, $order, true), $reasons));

            return [
                'printer' => $p,
                'toner' => $toner,
                'reasons' => $reasons,
                'primary' => $rank === null ? null : $order[$rank],
                'rank' => $rank,
                'site_name' => (string) $p->site?->name,
                'model' => (string) $p->model,
            ];
        })->filter(fn (array $i) => $i['reasons'] !== []);

        $counts = [
            'all' => $items->count(),
            'offline' => $items->filter(fn ($i) => in_array('offline', $i['reasons'], true))->count(),
            'low' => $items->filter(fn ($i) => in_array('low', $i['reasons'], true))->count(),
            'stale' => $items->filter(fn ($i) => in_array('stale', $i['reasons'], true))->count(),
        ];

        $visible = $items
            ->when($request->filled('site'), fn ($c) => $c->filter(fn ($i) => $i['printer']->site_id === (int) $request->query('site')))
            ->when($request->filled('status'), fn ($c) => $c->filter(fn ($i) => in_array($request->query('status'), $i['reasons'], true)))
            ->when($request->filled('q'), function ($c) use ($request) {
                $q = mb_strtolower($request->query('q'));

                return $c->filter(fn ($i) => str_contains(
                    mb_strtolower("{$i['model']} {$i['printer']->serial_number} {$i['printer']->short_serial} {$i['printer']->ip_address} {$i['site_name']}"),
                    $q,
                ));
            })
            ->sortBy([['rank', 'asc'], ['site_name', 'asc'], ['model', 'asc']])
            ->values();

        return view('printers.attention', [
            'items' => $visible,
            'counts' => $counts,
            'totalPrinters' => $all->count(),
            'sites' => Site::orderBy('name')->get(['id', 'name']),
            'lowPct' => $low,
        ]);
    }

    /** Ekspor daftar yang sama dengan filter aktif ke CSV yang dapat dibuka di Excel. */
    public function export(Request $request): StreamedResponse
    {
        $all = Printer::with(['site', 'latestReading'])->orderBy('site_id')->orderBy('model')->get();
        $printers = $this->applyFilters($all, $request);

        return response()->streamDownload(function () use ($printers) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8 dengan benar.

            fputcsv($output, [
                'Site', 'Model', 'Nomor seri', 'Serial pendek', 'Alamat IP', 'Jenis',
                'Status', 'Status dilaporkan', 'Toner terendah (%)', 'Meter terakhir',
                'Total', 'Hitam-putih', 'Warna', 'Terakhir online', 'Pesan offline',
            ], ',', '"', '');

            foreach ($printers as $printer) {
                $reading = $printer->latestReading;
                $values = [
                    $printer->site->name,
                    $printer->model,
                    $printer->serial_number,
                    $printer->short_serial,
                    $printer->ip_address,
                    $printer->is_color ? 'Warna' : 'Hitam-putih',
                    $printer->effective_status,
                    $printer->status,
                    $reading?->lowestToner(),
                    $reading?->read_at?->format('Y-m-d H:i:s'),
                    $reading?->total_impressions,
                    $reading?->bw_impressions,
                    $reading?->color_impressions,
                    $printer->last_online_at?->format('Y-m-d H:i:s'),
                    $printer->last_error,
                ];

                fputcsv($output, array_map(fn ($value) => $this->safeCsvValue($value), $values), ',', '"', '');
            }

            fclose($output);
        }, 'printer-hub-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function applyFilters(Collection $all, Request $request): Collection
    {
        $low = config('printerhub.low_toner_pct');
        $isLow = fn (Printer $p) => ($t = $p->latestReading?->lowestToner()) !== null && $t <= $low;

        return $all
            ->when($request->filled('site'), fn ($c) => $c->where('site_id', (int) $request->query('site')))
            ->when(in_array($request->query('status'), ['online', 'offline'], true),
                fn ($c) => $c->filter(fn ($p) => $p->effective_status === $request->query('status')))
            ->when($request->query('status') === 'low_toner', fn ($c) => $c->filter($isLow))
            ->when($request->filled('q'), function ($c) use ($request) {
                $q = mb_strtolower($request->query('q'));

                return $c->filter(fn ($p) => str_contains(
                    mb_strtolower("{$p->model} {$p->serial_number} {$p->short_serial} {$p->ip_address} {$p->site->name}"),
                    $q,
                ));
            })
            ->values();
    }

    private function safeCsvValue(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }

    /** Ekspor angka pemakaian dan penanda anomali untuk periode yang dipilih. */
    public function exportUsage(Request $request, Printer $printer, UsageCalculator $calculator): StreamedResponse
    {
        $period = $request->validate(['period' => ['nullable', 'in:day,week,month,year']])['period'] ?? 'day';
        $from = match ($period) {
            'week' => now()->subWeeks(12),
            'month' => now()->subMonths(12),
            'year' => now()->subYears(5),
            default => now()->subDays(30),
        };
        $rows = $calculator->calculate($printer, $from, now(), $period);
        $periodLabel = ['day' => 'harian', 'week' => 'mingguan', 'month' => 'bulanan', 'year' => 'tahunan'][$period];
        $serialFilePart = preg_replace('/[^A-Za-z0-9_-]/', '_', $printer->serial_number);

        return response()->streamDownload(function () use ($rows) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                'Periode', 'Waktu pembacaan terakhir', 'Total', 'Hitam-putih', 'Warna', 'Titik awal', 'Anomali',
            ], ',', '"', '');

            foreach ($rows as $row) {
                $anomaly = match ($row['anomaly']) {
                    'counter_reset' => 'Meter turun (reset/ganti board)',
                    'spike' => 'Lonjakan tak wajar',
                    default => '',
                };
                $values = [
                    $row['period'],
                    $row['last_read_at']?->format('Y-m-d H:i:s'),
                    $row['total'],
                    $row['bw'],
                    $row['color'],
                    $row['baseline'] ? 'Ya' : 'Tidak',
                    $anomaly,
                ];

                fputcsv($output, array_map(fn ($value) => $this->safeCsvValue($value), $values), ',', '"', '');
            }

            fclose($output);
        }, 'pemakaian-'.$serialFilePart.'-'.$periodLabel.'-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** Detail printer, pemakaian per periode, dan pembacaan terbaru. */
    public function show(Request $request, Printer $printer, UsageCalculator $calculator)
    {
        $printer->load(['site', 'latestReading']);
        $period = $request->validate(['period' => ['nullable', 'in:day,week,month,year']])['period'] ?? 'day';
        $from = match ($period) {
            'week' => now()->subWeeks(12),
            'month' => now()->subMonths(12),
            'year' => now()->subYears(5),
            default => now()->subDays(30),
        };
        $usage = array_reverse($calculator->calculate($printer, $from, now(), $period));
        $history = $printer->readings()->orderByDesc('read_at')->limit(1)->get();

        return view('printers.show', [
            'printer' => $printer,
            'reading' => $printer->latestReading,
            'history' => $history,
            'period' => $period,
            'usage' => $usage,
            'lowPct' => config('printerhub.low_toner_pct'),
            'currentUsage' => $request->user()->isTeknisi() ? $this->currentUsage($printer, $calculator) : null,
        ]);
    }

    /**
     * Lembar billing satu halaman untuk satu printer. Halaman yang sama dipakai untuk
     * cetak/PDF (dialog cetak browser) dan untuk PNG (dirender di browser, lihat billing-sheet.js).
     * ?aksi=pdf membuka dialog cetak otomatis, ?aksi=png mengunduh gambar otomatis.
     */
    public function billing(Request $request, Printer $printer, UsageCalculator $calculator)
    {
        $printer->load(['site', 'latestReading']);

        return view('printers.billing', [
            'printer' => $printer,
            'reading' => $printer->latestReading,
            // Periode berjalan = bulan ini, dihitung dengan UsageCalculator yang sama seperti halaman detail.
            'usage' => $this->currentUsage($printer, $calculator)['current'],
            'periodLabel' => now()->locale('id')->isoFormat('MMMM YYYY'),
            'generatedAt' => now(),
            'autoAction' => in_array($request->query('aksi'), ['pdf', 'png'], true) ? $request->query('aksi') : null,
        ]);
    }

    /**
     * Pemakaian bulan ini dan bulan lalu (untuk ringkasan teknisi).
     * Memakai UsageCalculator yang sama dengan tabel pemakaian, jadi angkanya konsisten.
     *
     * @return array{current: ?array<string, mixed>, previous: ?array<string, mixed>, current_label: string, previous_label: string}
     */
    private function currentUsage(Printer $printer, UsageCalculator $calculator): array
    {
        $now = now();
        $rows = collect($calculator->calculate($printer, $now->copy()->subMonthNoOverflow()->startOfMonth(), $now, 'month'))->keyBy('period');

        return [
            'current' => $rows->get($now->format('Y-m')),
            'previous' => $rows->get($now->copy()->subMonthNoOverflow()->format('Y-m')),
            'current_label' => $now->copy()->locale('id')->isoFormat('MMMM YYYY'),
            'previous_label' => $now->copy()->subMonthNoOverflow()->locale('id')->isoFormat('MMMM YYYY'),
        ];
    }

    /** Hapus printer beserta riwayatnya (khusus admin, mis. printer sudah dibuang). */
    public function destroy(Printer $printer): RedirectResponse
    {
        $printer->delete();

        return redirect()->route('printers.index')->with('status', "Printer {$printer->serial_number} dihapus.");
    }
}
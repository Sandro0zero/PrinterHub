<?php

namespace App\Services;

use App\Models\Printer;
use Carbon\CarbonInterface;

class UsageCalculator
{
    public const PERIODS = ['day', 'week', 'month', 'year'];

    /**
     * Ubah baris "billing" dari agent menjadi total / hitam-putih / warna.
     * Mengembalikan null bila tidak ada satu pun angka yang dikenali.
     *
     * @param  array<int, array{label:string, value:int|string}>  $billing
     * @return array{total:int, bw:int, color:int}|null
     */
    public function extractCounters(array $billing, bool $isColor): ?array
    {
        $map = [];
        foreach ($billing as $row) {
            $map[mb_strtolower(trim((string) ($row['label'] ?? '')))] = (int) ($row['value'] ?? 0);
        }

        $labels = config('printerhub.labels');
        $pick = fn (array $names) => collect($names)->filter(fn ($n) => array_key_exists($n, $map))->map(fn ($n) => $map[$n]);

        $totals = $pick($labels['total']);
        $blacks = $pick($labels['black']);
        $colors = $pick($labels['color']);

        if ($totals->isEmpty() && $blacks->isEmpty() && $colors->isEmpty()) {
            return null;
        }

        // Color Large adalah rincian yang sudah termasuk di Color Impressions.
        $color = $colors->sum();
        $bw = $blacks->isNotEmpty() ? $blacks->sum() : null;
        $total = $totals->isNotEmpty() ? $totals->first() : ($bw ?? 0) + $color;

        if ($bw === null && $colors->isEmpty()) {
            // Meter total saja tidak berisi pecahan warna. Untuk printer warna,
            // jangan menampilkan total seolah-olah seluruhnya hitam-putih.
            $bw = $isColor ? null : $total;
        } elseif ($bw === null) {
            // Jika ada counter warna tersendiri tanpa counter hitam,
            // selisih terhadap total dapat dipakai sebagai hitam-putih.
            $bw = max($total - $color, 0);
        }

        return ['total' => (int) $total, 'bw' => (int) $bw, 'color' => (int) $color];
    }

    /**
     * Selisih meter antar periode. Pembacaan terakhir di tiap periode dibandingkan dengan
     * pembacaan terakhir periode sebelumnya (periode pertama memakai pembacaan sebelum $from).
     *
     * anomaly: 'counter_reset' (meter turun, mis. board diganti) | 'spike' (lonjakan tak wajar) | null.
     * 'counter_reset' tidak diberi angka (selisihnya tidak bermakna); 'spike' tetap menampilkan angka tetapi ditandai.
     *
     * @return list<array<string, mixed>>
     */
    public function calculate(Printer $printer, CarbonInterface $from, CarbonInterface $to, string $period = 'day'): array
    {
        $period = in_array($period, self::PERIODS, true) ? $period : 'day';

        $prev = $printer->readings()->where('read_at', '<', $from)->orderByDesc('read_at')->first();
        $readings = $printer->readings()->whereBetween('read_at', [$from, $to])->orderBy('read_at')->get();
        $maxPerDay = config('printerhub.anomaly.max_per_day');

        $rows = [];
        foreach ($readings->groupBy(fn ($r) => $this->bucketKey($r->read_at, $period)) as $key => $group) {
            $last = $group->last();
            $row = [
                'period' => $key,
                'last_read_at' => $last->read_at,
                'total' => null, 'bw' => null, 'color' => null, 'color_large' => null,
                'baseline' => $prev === null,
                'anomaly' => null,
            ];

            if ($prev !== null) {
                $d = [
                    'total' => $this->delta($last->total_impressions, $prev->total_impressions),
                    'bw' => $this->delta($last->bw_impressions, $prev->bw_impressions),
                    'color' => $this->delta($last->color_impressions, $prev->color_impressions),
                    'color_large' => $this->delta($last->colorLargeImpressions(), $prev->colorLargeImpressions()),
                ];
                $days = max(1, ceil(abs($last->read_at->diffInHours($prev->read_at)) / 24));

                if (collect($d)->contains(fn ($v) => $v !== null && $v < 0)) {
                    $row['anomaly'] = 'counter_reset';
                } elseif (collect($d)->contains(fn ($v) => $v !== null && $v > $maxPerDay * $days)) {
                    $row['anomaly'] = 'spike';
                    $row = array_merge($row, $d);
                } else {
                    $row = array_merge($row, $d);
                }
            }

            $rows[] = $row;
            $prev = $last;
        }

        return $rows;
    }

    private function delta(?int $now, ?int $before): ?int
    {
        return ($now === null || $before === null) ? null : $now - $before;
    }

    private function bucketKey(CarbonInterface $at, string $period): string
    {
        return match ($period) {
            'week' => $at->format('o-\WW'),
            'month' => $at->format('Y-m'),
            'year' => $at->format('Y'),
            default => $at->format('Y-m-d'),
        };
    }
}

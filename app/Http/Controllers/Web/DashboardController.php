<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Printer;
use App\Models\Site;
use App\Services\UsageCalculator;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /** Jumlah hari pada grafik pemakaian di dashboard. */
    private const TREND_DAYS = 14;

    public function index(UsageCalculator $calculator): View
    {
        $printers = Printer::with(['site', 'latestReading'])->orderBy('site_id')->orderBy('model')->get();
        $lowPct = config('printerhub.low_toner_pct');
        $lowToner = fn (Printer $printer) => ($toner = $printer->latestReading?->lowestToner()) !== null && $toner <= $lowPct;
        $attention = $printers
            ->filter(fn (Printer $printer) => ! $printer->is_online || $lowToner($printer))
            ->sortBy(fn (Printer $printer) => $printer->is_online ? 1 : 0)
            ->take(8)
            ->values();

        $online = $printers->where('is_online', true)->count();
        $offline = $printers->where('is_online', false)->count();
        $lowOnline = $printers->filter(fn (Printer $printer) => $printer->is_online && $lowToner($printer))->count();

        return view('dashboard.index', [
            'stats' => [
                'printers' => $printers->count(),
                'online' => $online,
                'offline' => $offline,
                'low_toner' => $printers->filter($lowToner)->count(),
            ],
            // Komposisi saling lepas: online normal + online toner rendah + offline = total printer.
            'composition' => [
                'ok' => max(0, $online - $lowOnline),
                'low' => $lowOnline,
                'offline' => $offline,
            ],
            'usage' => $this->usageTrend($printers, $calculator),
            'attention' => $attention,
            'sites' => Site::withCount('printers')->orderBy('name')->get(),
            // Ringkasan per site (printer total & online) untuk bar progres di panel Site.
            'siteStats' => $printers->groupBy('site_id')->map(fn (Collection $group) => [
                'total' => $group->count(),
                'online' => $group->where('is_online', true)->count(),
            ])->all(),
            'lowPct' => $lowPct,
        ]);
    }

    /**
     * Total halaman tercetak per hari (semua printer) dan printer paling aktif.
     * Memakai UsageCalculator yang sama dengan halaman detail printer; periode yang ditandai
     * anomali (meter turun / lonjakan tak wajar) tidak ikut dihitung agar grafik tidak menyesatkan.
     *
     * @param  Collection<int, Printer>  $printers
     * @return array<string, mixed>
     */
    private function usageTrend(Collection $printers, UsageCalculator $calculator): array
    {
        $days = self::TREND_DAYS;
        $from = now()->subDays($days - 1)->startOfDay();
        $to = now()->endOfDay();

        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $date = $from->copy()->addDays($i);
            $series[$date->format('Y-m-d')] = ['date' => $date, 'total' => null];
        }

        $perPrinter = [];
        $ignored = 0;

        foreach ($printers as $printer) {
            $sum = 0;
            $hasData = false;

            foreach ($calculator->calculate($printer, $from, $to, 'day') as $row) {
                if ($row['anomaly'] !== null) {
                    $ignored++;
                    continue;
                }
                if ($row['total'] === null || ! isset($series[$row['period']])) {
                    continue;
                }

                $series[$row['period']]['total'] = ($series[$row['period']]['total'] ?? 0) + $row['total'];
                $sum += $row['total'];
                $hasData = true;
            }

            if ($hasData) {
                $perPrinter[] = ['printer' => $printer, 'total' => $sum];
            }
        }

        $series = array_values($series);
        $total = (int) collect($series)->sum('total');
        $recent = (int) collect(array_slice($series, -7))->sum('total');
        $previous = (int) collect(array_slice($series, 0, 7))->sum('total');

        return [
            'series' => $series,
            'has_data' => collect($series)->contains(fn (array $day) => $day['total'] !== null),
            'total' => $total,
            'avg' => (int) round($total / $days),
            'recent' => $recent,
            'change' => $previous > 0 ? (int) round(($recent - $previous) / $previous * 100) : null,
            'top' => collect($perPrinter)->sortByDesc('total')->take(5)->values(),
            'ignored' => $ignored,
            'days' => $days,
        ];
    }
}
{{-- ===== Pemakaian per periode ===== --}}
<section class="dx-panel pd-usage">
    <div class="dx-panel-head pd-usage-head">
        <div><h2>Pemakaian per periode</h2><p>Jumlah halaman yang dicetak pada tiap periode.</p></div>
        <div class="pd-usage-tools">
            <div class="pd-seg" role="group" aria-label="Pilih periode">
                @foreach (['day' => 'Harian', 'week' => 'Mingguan', 'month' => 'Bulanan', 'year' => 'Tahunan'] as $key => $label)
                    <a href="{{ route('printers.show', [$printer, 'period' => $key]) }}" class="{{ $period === $key ? 'on' : '' }}" aria-current="{{ $period === $key ? 'true' : 'false' }}" title="{{ ['day' => '30 hari', 'week' => '12 minggu', 'month' => '12 bulan', 'year' => '5 tahun'][$key] }}">{{ $label }}</a>
                @endforeach
            </div>
            @unless (auth()->user()->isTeknisi())
                <a class="btn btn-secondary btn-sm btn-icon" href="{{ route('printers.usage.export', [$printer, 'period' => $period]) }}"><x-icon name="download" :size="14" />Ekspor CSV</a>
            @endunless
        </div>
    </div>
    @php
        $chartRows = array_reverse($usage);
        $series = [
            ['key' => 'total', 'label' => 'Total', 'color' => 'var(--brand)'],
            ['key' => 'bw', 'label' => 'Hitam-putih', 'color' => '#64748b'],
            ['key' => 'color', 'label' => 'Warna', 'color' => '#a855f7'],
        ];
        $chartValues = collect($chartRows)->flatMap(fn ($row) => collect([$row['total'], $row['bw'], $row['color']])->filter(fn ($value) => $value !== null));
        $chartMax = max(1, (int) $chartValues->max());
        $chartPaths = [];
        foreach ($series as $metric) {
            $segments = [];
            $points = [];
            foreach ($chartRows as $index => $row) {
                $value = $row[$metric['key']];
                if ($value === null) {
                    if (count($points) > 1) $segments[] = implode(' ', $points);
                    $points = [];
                    continue;
                }
                $x = count($chartRows) > 1 ? 36 + ($index * 648 / (count($chartRows) - 1)) : 360;
                $y = 180 - ($value / $chartMax * 150);
                $points[] = round($x, 1).','.round($y, 1);
            }
            if (count($points) > 1) $segments[] = implode(' ', $points);
            $chartPaths[$metric['key']] = $segments;
        }
        $areas = [];
        foreach ($chartPaths['total'] as $segment) {
            $pts = explode(' ', $segment);
            $areas[] = explode(',', $pts[0])[0].',180 '.$segment.' '.explode(',', end($pts))[0].',180';
        }
    @endphp
    @if ($chartValues->isNotEmpty())
        <div class="dx-chart pd-chart">
            <div class="pd-legend" aria-label="Legenda grafik">
                @foreach ($series as $metric)
                    @if ($metric['key'] !== 'color' || $printer->is_color)
                        <span><i style="background:{{ $metric['color'] }}"></i>{{ $metric['label'] }}</span>
                    @endif
                @endforeach
            </div>
            <svg viewBox="0 0 720 220" role="img" aria-label="Grafik pemakaian {{ ['day' => 'harian', 'week' => 'mingguan', 'month' => 'bulanan', 'year' => 'tahunan'][$period] }}">
                <defs><linearGradient id="pdArea" x1="0" y1="0" x2="0" y2="1"><stop offset="0" class="pd-area-a" /><stop offset="1" class="pd-area-b" /></linearGradient></defs>
                <line x1="36" y1="30" x2="684" y2="30" class="chart-gridline" />
                <line x1="36" y1="105" x2="684" y2="105" class="chart-gridline" />
                <line x1="36" y1="180" x2="684" y2="180" class="chart-gridline" />
                <text x="30" y="25" text-anchor="end" class="chart-label">{{ number_format($chartMax) }}</text>
                <text x="30" y="100" text-anchor="end" class="chart-label">{{ number_format((int) round($chartMax / 2)) }}</text>
                <text x="30" y="175" text-anchor="end" class="chart-label">0</text>
                @foreach ($areas as $area)
                    <polygon points="{{ $area }}" fill="url(#pdArea)" />
                @endforeach
                @foreach ($series as $metric)
                    @foreach ($chartPaths[$metric['key']] as $points)
                        <polyline points="{{ $points }}" fill="none" style="stroke:{{ $metric['color'] }}" stroke-width="{{ $metric['key'] === 'total' ? 3 : 2 }}" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="{{ $metric['key'] !== 'total' ? '1 0' : 'none' }}" opacity="{{ $metric['key'] !== 'total' ? '.85' : '1' }}" />
                    @endforeach
                    @foreach ($chartRows as $index => $row)
                        @if ($row[$metric['key']] !== null)
                            @php
                                $x = count($chartRows) > 1 ? 36 + ($index * 648 / (count($chartRows) - 1)) : 360;
                                $y = 180 - ($row[$metric['key']] / $chartMax * 150);
                            @endphp
                            <circle class="pd-dot" cx="{{ round($x, 1) }}" cy="{{ round($y, 1) }}" r="{{ $metric['key'] === 'total' ? 4 : 3 }}" style="fill:{{ $metric['color'] }}">
                                <title>{{ $row['period'] }} · {{ $metric['label'] }}: {{ number_format($row[$metric['key']]) }}</title>
                            </circle>
                        @endif
                    @endforeach
                @endforeach
                @if (count($chartRows) > 0)
                    <text x="36" y="208" class="chart-label">{{ $chartRows[0]['period'] }}</text>
                    <text x="684" y="208" text-anchor="end" class="chart-label">{{ $chartRows[count($chartRows) - 1]['period'] }}</text>
                @endif
            </svg>
        </div>
    @else
        <div class="dx-empty"><span><x-icon name="clock" :size="20" /></span><strong>Grafik belum tersedia</strong><p>Grafik akan tampil setelah tersedia dua pembacaan harian.</p></div>
    @endif
    <div class="pd-table-wrap">
    <table class="pd-table">
        <thead><tr>
            <th>Periode</th><th>Waktu pembacaan terakhir</th><th class="num">Total</th><th class="num">B/W</th>
            @if ($printer->is_color)
                <th class="num">Warna</th><th class="num">Color Large</th>
            @endif
            <th>Catatan</th>
        </tr></thead>
        <tbody>
        @forelse ($usage as $row)
            <tr>
                <td><strong>{{ $row['period'] }}</strong></td>
                <td class="muted">{{ $row['last_read_at']?->format('d M Y, H:i') }}</td>
                <td class="num"><strong>{{ $row['total'] !== null ? number_format($row['total']) : '—' }}</strong></td>
                <td class="num">{{ $row['bw'] !== null ? number_format($row['bw']) : '—' }}</td>
                @if ($printer->is_color)
                    <td class="num">{{ $row['color'] !== null ? number_format($row['color']) : '—' }}</td>
                    <td class="num">{{ $row['color_large'] !== null ? number_format($row['color_large']) : '—' }}</td>
                @endif
                <td>
                    @if ($row['anomaly'] === 'counter_reset')
                        <span class="dx-chip is-warn">Meter turun (reset/ganti board)</span>
                    @elseif ($row['anomaly'] === 'spike')
                        <span class="dx-chip is-warn">Lonjakan tak wajar</span>
                    @elseif ($row['baseline'])
                        <span class="dx-chip is-muted">Titik awal</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ $printer->is_color ? 7 : 5 }}" class="muted">Belum ada pembacaan untuk periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</section>
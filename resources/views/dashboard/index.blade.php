@extends('layouts.app')
@section('title', 'Ringkasan - Printer Hub')
@section('eyebrow', 'OVERVIEW')

@section('content')
@php
    $total = max(1, $stats['printers']);
    $availability = $stats['printers'] > 0 ? (int) round($stats['online'] / $stats['printers'] * 100) : 0;
    $needAttention = $stats['offline'] + $composition['low'];

    // Donut ketersediaan: tiga busur (normal, toner rendah, offline) yang saling lepas.
    $r = 52; $circ = 2 * M_PI * $r;
    $arcs = [];
    $offset = 0;
    foreach (['ok' => 'seg-ok', 'low' => 'seg-low', 'offline' => 'seg-off'] as $key => $cls) {
        $len = $composition[$key] / $total * $circ;
        if ($len > 0) { $arcs[] = ['cls' => $cls, 'len' => round($len, 2), 'off' => round(-$offset, 2)]; }
        $offset += $len;
    }

    $hour = (int) now()->format('G');
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $firstName = \Illuminate\Support\Str::of(auth()->user()->name)->before(' ');

    // Sparkline cetakan harian untuk kartu "Total printer".
    $sparkValues = collect($usage['series'])->map(fn ($day) => (int) ($day['total'] ?? 0))->all();
    $sparkMax = max(1, max($sparkValues));
    $sparkStep = 100 / max(1, count($sparkValues) - 1);
    $sparkPoints = collect($sparkValues)->map(fn ($v, $i) => round($i * $sparkStep, 2).','.round(31 - $v / $sparkMax * 27, 2))->implode(' ');
@endphp

{{-- ===== Hero ===== --}}
<section class="dx-hero" aria-label="Ringkasan kondisi printer">
    <div class="dx-hero-copy">
        <span class="dx-hero-eyebrow">MONITORING PRINTER</span>
        <h1>{{ $greeting }}, {{ $firstName }}</h1>
        <p>
            @if ($stats['printers'] === 0)
                Belum ada printer terdaftar. Printer akan muncul setelah agent melapor.
            @elseif ($needAttention === 0)
                Semua <strong data-countup="{{ $stats['printers'] }}">{{ number_format($stats['printers']) }}</strong> printer berjalan normal.
            @else
                <strong>{{ number_format($needAttention) }}</strong> dari {{ number_format($stats['printers']) }} printer perlu perhatian hari ini.
            @endif
        </p>
        <div class="dx-hero-actions">
            <a class="dx-hero-btn" href="{{ route('printers.index') }}">Lihat semua printer <span aria-hidden="true">→</span></a>
            @if ($stats['offline'] > 0)
                <a class="dx-hero-link" href="{{ route('printers.index', ['status' => 'offline']) }}">{{ number_format($stats['offline']) }} offline</a>
            @endif
        </div>
    </div>

    <div class="dx-hero-gauge">
        <div class="dx-donut" role="img" aria-label="Online normal {{ $composition['ok'] }}, online toner rendah {{ $composition['low'] }}, offline {{ $composition['offline'] }}">
            <svg viewBox="0 0 120 120">
                <circle class="dx-donut-track" cx="60" cy="60" r="{{ $r }}" />
                @foreach ($arcs as $arc)
                    <circle class="dx-donut-arc {{ $arc['cls'] }}" cx="60" cy="60" r="{{ $r }}" stroke-dasharray="{{ $arc['len'] }} {{ round($circ - $arc['len'], 2) }}" stroke-dashoffset="{{ $arc['off'] }}" />
                @endforeach
            </svg>
            <div class="dx-donut-value"><strong>{{ $availability }}<small>%</small></strong><span>online</span></div>
        </div>
        <ul class="dx-legend">
            <li><i class="seg-ok"></i>Online normal <b>{{ number_format($composition['ok']) }}</b></li>
            <li><i class="seg-low"></i>Toner rendah <b>{{ number_format($composition['low']) }}</b></li>
            <li><i class="seg-off"></i>Offline <b>{{ number_format($composition['offline']) }}</b></li>
        </ul>
    </div>
</section>

{{-- ===== KPI ===== --}}
<div class="dx-kpis">
    <a class="dx-kpi dx-blue" href="{{ route('printers.index') }}">
        <span class="dx-kpi-icon"><x-icon name="printer" :size="20" /></span>
        <span class="dx-kpi-label">Total printer</span>
        <strong>{{ number_format($stats['printers']) }}</strong>
        <span class="dx-kpi-note">Terdaftar di seluruh site</span>
        @if ($usage['has_data'])
            <svg class="dx-spark" viewBox="0 0 100 34" preserveAspectRatio="none" aria-hidden="true"><polygon class="dx-spark-area" points="0,34 {{ $sparkPoints }} 100,34" /><polyline class="dx-spark-line" points="{{ $sparkPoints }}" /></svg>
            <span class="dx-kpi-cap"><span>Cetakan {{ $usage['days'] }} hari</span>@if ($usage['change'] !== null)<b class="{{ $usage['change'] < 0 ? 'is-down' : '' }}" title="Dibanding 7 hari sebelumnya">{{ $usage['change'] > 0 ? '+' : '' }}{{ $usage['change'] }}%</b>@endif</span>
        @else
            <span class="dx-kpi-bar"><i style="width:100%"></i></span>
        @endif
    </a>
    <a class="dx-kpi dx-green" href="{{ route('printers.index', ['status' => 'online']) }}">
        <span class="dx-kpi-icon"><x-icon name="activity" :size="20" /></span>
        <span class="dx-kpi-label">Online</span>
        <strong data-countup="{{ $stats['online'] }}">{{ number_format($stats['online']) }}</strong>
        <span class="dx-kpi-note">Melapor dalam {{ config('printerhub.stale_after_minutes') }} menit</span>
        <span class="dx-kpi-bar"><i style="width:{{ round($stats['online'] / $total * 100) }}%"></i></span>
    </a>
    <a class="dx-kpi dx-red" href="{{ route('printers.index', ['status' => 'offline']) }}">
        <span class="dx-kpi-icon"><x-icon name="power" :size="20" /></span>
        <span class="dx-kpi-label">Offline</span>
        <strong data-countup="{{ $stats['offline'] }}">{{ number_format($stats['offline']) }}</strong>
        <span class="dx-kpi-note">Perlu pemeriksaan</span>
        <span class="dx-kpi-bar"><i style="width:{{ round($stats['offline'] / $total * 100) }}%"></i></span>
    </a>
    <a class="dx-kpi dx-amber" href="{{ route('printers.index', ['status' => 'low_toner']) }}">
        <span class="dx-kpi-icon"><x-icon name="droplet" :size="20" /></span>
        <span class="dx-kpi-label">Toner rendah</span>
        <strong data-countup="{{ $stats['low_toner'] }}">{{ number_format($stats['low_toner']) }}</strong>
        <span class="dx-kpi-note">Sisa toner ≤ {{ $lowPct }}%</span>
        <span class="dx-kpi-bar"><i style="width:{{ round($stats['low_toner'] / $total * 100) }}%"></i></span>
    </a>
</div>

@php
    $series = $usage['series'];
    $count = count($series);
    $max = max(1, (int) collect($series)->pluck('total')->filter(fn ($v) => $v !== null)->max());
    $magnitude = 10 ** (int) floor(log10($max));
    $niceMax = (int) (ceil($max / $magnitude) * $magnitude);
    $plotL = 46; $plotR = 636; $plotTop = 22; $plotBase = 168; $plotH = $plotBase - $plotTop;
    $slot = ($plotR - $plotL) / $count;
    $barW = min(30, $slot * 0.6);
    $topMax = max(1, (int) ($usage['top']->first()['total'] ?? 0));
    $avgY = round($plotBase - min($usage['avg'], $niceMax) / $niceMax * $plotH, 1);
@endphp

{{-- ===== Grafik + printer paling aktif ===== --}}
<div class="dx-cols">
    <section class="dx-panel dx-usage">
        <div class="dx-panel-head">
            <div><h2>Pemakaian cetak</h2><p>Total halaman semua printer, {{ $usage['days'] }} hari terakhir.</p></div>
            @if ($usage['change'] !== null)
                <span class="dx-trend {{ $usage['change'] >= 0 ? 'is-up' : 'is-down' }}" title="Dibanding 7 hari sebelumnya"><x-icon :name="$usage['change'] >= 0 ? 'trend' : 'trend-down'" :size="13" />{{ $usage['change'] > 0 ? '+' : '' }}{{ $usage['change'] }}%</span>
            @endif
        </div>

        @if ($usage['has_data'])
            <div class="dx-chart" data-dx-chart>
                <svg viewBox="0 0 640 190" role="img" aria-label="Grafik total cetakan harian {{ $usage['days'] }} hari terakhir">
                    <defs>
                        <linearGradient id="dxBar" x1="0" y1="0" x2="0" y2="1"><stop offset="0" class="dx-stop-a" /><stop offset="1" class="dx-stop-b" /></linearGradient>
                        <linearGradient id="dxBarLatest" x1="0" y1="0" x2="0" y2="1"><stop offset="0" class="dx-stop-c" /><stop offset="1" class="dx-stop-a" /></linearGradient>
                    </defs>
                    <line x1="{{ $plotL }}" y1="{{ $plotTop }}" x2="{{ $plotR }}" y2="{{ $plotTop }}" class="chart-gridline" />
                    <line x1="{{ $plotL }}" y1="{{ $plotTop + $plotH / 2 }}" x2="{{ $plotR }}" y2="{{ $plotTop + $plotH / 2 }}" class="chart-gridline" />
                    <line x1="{{ $plotL }}" y1="{{ $plotBase }}" x2="{{ $plotR }}" y2="{{ $plotBase }}" class="chart-gridline" />
                    <text x="{{ $plotL - 8 }}" y="{{ $plotTop + 4 }}" text-anchor="end" class="chart-label">{{ number_format($niceMax) }}</text>
                    <text x="{{ $plotL - 8 }}" y="{{ $plotTop + $plotH / 2 + 4 }}" text-anchor="end" class="chart-label">{{ number_format((int) round($niceMax / 2)) }}</text>
                    <text x="{{ $plotL - 8 }}" y="{{ $plotBase + 4 }}" text-anchor="end" class="chart-label">0</text>

                    @foreach ($series as $i => $day)
                        @php $x = round($plotL + $i * $slot + ($slot - $barW) / 2, 1); @endphp
                        @if ($day['total'] === null)
                            <rect class="chart-bar-empty" x="{{ $x }}" y="{{ $plotBase - 2 }}" width="{{ round($barW, 1) }}" height="2" rx="1"><title>{{ $day['date']->format('d M Y') }} · belum ada pembacaan</title></rect>
                        @else
                            @php
                                $h = max(3, round($day['total'] / $niceMax * $plotH, 1));
                                $cx = round($x + $barW / 2, 1);
                                $labelX = min(max($cx, $plotL + 24), $plotR - 24);
                            @endphp
                            <g class="dx-bar {{ $loop->last ? 'is-latest' : '' }}" style="--i: {{ $i }}" data-date="{{ $day['date']->format('d M Y') }}" data-value="{{ $day['total'] }}" data-prev="{{ $i > 0 ? ($series[$i - 1]['total'] ?? '') : '' }}">
                                <rect class="dx-bar-hit" x="{{ round($plotL + $i * $slot, 1) }}" y="{{ $plotTop }}" width="{{ round($slot, 1) }}" height="{{ $plotH }}" />
                                <rect class="dx-bar-rect" x="{{ $x }}" y="{{ round($plotBase - $h, 1) }}" width="{{ round($barW, 1) }}" height="{{ $h }}" rx="5"></rect>
                                <text class="dx-bar-value" x="{{ $labelX }}" y="{{ max(11, round($plotBase - $h - 7, 1)) }}" text-anchor="middle">{{ number_format($day['total']) }}</text>
                            </g>
                        @endif
                    @endforeach

                    @if ($usage['avg'] > 0)
                        <line class="dx-avg-line" x1="{{ $plotL }}" y1="{{ $avgY }}" x2="{{ $plotR }}" y2="{{ $avgY }}" />
                    @endif

                    <text x="{{ $plotL }}" y="186" class="chart-label">{{ $series[0]['date']->format('d M') }}</text>
                    <text x="{{ round($plotL + (intdiv($count, 2) + .5) * $slot, 1) }}" y="186" text-anchor="middle" class="chart-label">{{ $series[intdiv($count, 2)]['date']->format('d M') }}</text>
                    <text x="{{ $plotR }}" y="186" text-anchor="end" class="chart-label">{{ $series[$count - 1]['date']->format('d M') }}</text>
                </svg>
                <div class="dx-tooltip" data-dx-tooltip role="tooltip" aria-hidden="true"></div>
            </div>
            <div class="dx-chart-legend"><span><i class="dx-key-bar"></i>Halaman per hari</span><span><i class="dx-key-avg"></i>Rata-rata</span></div>

            <div class="dx-stats">
                <div><span>Total {{ $usage['days'] }} hari</span><strong>{{ number_format($usage['total']) }}</strong></div>
                <div><span>Rata-rata per hari</span><strong>{{ number_format($usage['avg']) }}</strong></div>
                <div><span>7 hari terakhir</span><strong>{{ number_format($usage['recent']) }}</strong></div>
            </div>
            @if ($usage['ignored'] > 0)
                <p class="dx-note">{{ number_format($usage['ignored']) }} periode dengan meter turun atau lonjakan tak wajar tidak dihitung.</p>
            @endif
        @else
            <div class="dx-empty"><span><x-icon name="clock" :size="20" /></span><strong>Grafik belum tersedia</strong><p>Tampil setelah ada pembacaan meter selama beberapa hari.</p></div>
        @endif
    </section>

    <section class="dx-panel">
        <div class="dx-panel-head">
            <div><h2>Printer paling aktif</h2><p>Total cetakan {{ $usage['days'] }} hari terakhir.</p></div>
        </div>
        @if ($usage['top']->isNotEmpty())
            <ol class="dx-top">
                @foreach ($usage['top'] as $row)
                    <li>
                        <a class="dx-top-item rank-{{ $loop->iteration }}" href="{{ route('printers.show', $row['printer']) }}">
                            <span class="dx-rank">{{ $loop->iteration }}</span>
                            <span class="dx-top-main">
                                <strong>{{ $row['printer']->model ?: 'Printer tanpa model' }}</strong>
                                <small>{{ $row['printer']->site->name }}</small>
                                <span class="dx-track"><span style="width: {{ round($row['total'] / $topMax * 100) }}%"></span></span>
                            </span>
                            <span class="dx-top-value">{{ number_format($row['total']) }}<small>hlm</small></span>
                        </a>
                    </li>
                @endforeach
            </ol>
        @else
            <div class="dx-empty"><span><x-icon name="clock" :size="20" /></span><strong>Belum ada data pemakaian</strong><p>Muncul setelah printer punya pembacaan meter.</p></div>
        @endif
    </section>
</div>

{{-- ===== Perlu perhatian + Site ===== --}}
<div class="dx-cols dx-cols-even">
    <section class="dx-panel">
        <div class="dx-panel-head">
            <div><h2>Perlu perhatian @if ($attention->isNotEmpty())<span class="dx-count">{{ $attention->count() }}</span>@endif</h2><p>Printer offline, data basi, atau toner rendah.</p></div>
            <a class="dx-link" href="{{ route('printers.index') }}">Lihat printer <span aria-hidden="true">→</span></a>
        </div>
        @if ($attention->isNotEmpty())
            <div class="dx-list">
                @foreach ($attention as $printer)
                    @php $toner = $printer->latestReading?->lowestToner(); @endphp
                    <a class="dx-row" href="{{ route('printers.show', $printer) }}" aria-label="Lihat {{ $printer->model ?: 'printer tanpa model' }}">
                        <span class="dx-dot {{ $printer->is_online ? 'is-warn' : 'is-bad' }}"></span>
                        <span class="dx-row-main">
                            <strong>{{ $printer->model ?: 'Printer tanpa model' }}</strong>
                            <small>{{ $printer->site->name }} · {{ $printer->serial_number }}</small>
                            @if ($toner !== null)
                                <span class="dx-mini {{ $toner <= $lowPct ? 'is-low' : '' }}" role="img" aria-label="Toner {{ $toner }}%"><i style="width: {{ min(100, max(0, $toner)) }}%"></i></span>
                            @endif
                        </span>
                        @if (! $printer->is_online)
                            <span class="dx-chip is-bad">{{ $printer->is_stale ? 'Data basi' : ($printer->last_error ?: 'Offline') }}</span>
                        @elseif ($toner !== null)
                            <span class="dx-chip is-warn">Toner {{ $toner }}%</span>
                        @endif
                        <span class="dx-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
        @else
            <div class="dx-empty is-ok"><span><x-icon name="check" :size="20" /></span><strong>Semua terlihat baik</strong><p>Belum ada printer yang perlu perhatian.</p></div>
        @endif
    </section>

    <section class="dx-panel">
        <div class="dx-panel-head">
            <div><h2>Site</h2><p>Status heartbeat agent tiap kantor.</p></div>
            @if (auth()->user()->isAdmin())
                <a class="dx-link" href="{{ route('admin.sites.index') }}">Kelola site <span aria-hidden="true">→</span></a>
            @endif
        </div>
        <div class="dx-list">
            @forelse ($sites as $site)
                @php
                    $st = $siteStats[$site->id] ?? ['total' => $site->printers_count, 'online' => 0];
                    $onlinePct = $st['total'] > 0 ? (int) round($st['online'] / $st['total'] * 100) : 0;
                    $siteState = ! $site->last_seen_at ? 'off' : ($site->last_seen_at->lt(now()->subMinutes(config('printerhub.stale_after_minutes'))) ? 'warn' : 'ok');
                @endphp
                <div class="dx-row is-static">
                    <span class="dx-site-mark hue-{{ crc32($site->name) % 5 }}">{{ mb_strtoupper(mb_substr($site->name, 0, 1)) }}<i class="dx-site-dot is-{{ $siteState }}"></i></span>
                    <span class="dx-row-main">
                        <strong>{{ $site->name }}</strong>
                        <small>{{ $st['online'] }}/{{ $st['total'] }} printer online · {{ $site->last_seen_at?->diffForHumans() ?? 'belum melapor' }}</small>
                        <span class="dx-mini is-ok" role="img" aria-label="{{ $onlinePct }}% printer online"><i style="width: {{ $onlinePct }}%"></i></span>
                    </span>
                    @if (! $site->last_seen_at)
                        <span class="dx-chip is-muted">Belum melapor</span>
                    @elseif ($site->last_seen_at->lt(now()->subMinutes(config('printerhub.stale_after_minutes'))))
                        <span class="dx-chip is-warn">Basi</span>
                    @else
                        <span class="dx-chip is-ok">Online</span>
                    @endif
                </div>
            @empty
                <div class="dx-empty"><span><x-icon name="site" :size="20" /></span><strong>Belum ada site</strong><p>Site dibuat saat agent disetujui admin.</p></div>
            @endforelse
        </div>
    </section>
</div>
@endsection
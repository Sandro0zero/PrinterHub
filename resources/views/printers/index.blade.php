@extends('layouts.app')
@section('title', 'Daftar Printer - Printer Hub')
@section('eyebrow', 'INVENTARIS PERANGKAT')

@section('content')
@php
    $tonerColor = fn (?string $name) => match (true) {
        str_contains(strtolower((string) $name), 'cyan') => '#06b6d4',
        str_contains(strtolower((string) $name), 'magenta') => '#d946ef',
        str_contains(strtolower((string) $name), 'yellow') => '#eab308',
        str_contains(strtolower((string) $name), 'black') => '#64748b',
        default => null,
    };
    $inkLabel = fn (?string $name) => match (true) {
        str_contains(strtolower((string) $name), 'cyan') => 'Cyan',
        str_contains(strtolower((string) $name), 'magenta') => 'Magenta',
        str_contains(strtolower((string) $name), 'yellow') => 'Yellow',
        str_contains(strtolower((string) $name), 'black') => 'Black',
        default => 'Toner',
    };
    $selectedSite = $sites->firstWhere('id', (int) request('site'));
    $searchFilter = request()->filled('q') ? ['q' => request('q')] : [];
    $pillQuery = fn (string $status) => array_filter(
        ['q' => request('q'), 'site' => request('site'), 'status' => $status],
        fn ($value) => $value !== null && $value !== '',
    );
    $activeStatus = (string) request('status', '');
    $pills = [
        ['', 'Semua', $stats['total'], 'all'],
        ['online', 'Online', $stats['online'], 'ok'],
        ['offline', 'Offline', $stats['offline'], 'bad'],
        ['low_toner', 'Toner rendah', $stats['low_toner'], 'warn'],
    ];
    $hasFilter = request()->hasAny(['q', 'site', 'status']);
@endphp

<div class="page-intro printer-page-intro">
    <div>
        <span class="eyebrow">INVENTARIS PERANGKAT</span>
        <h1>Daftar printer</h1>
        <p class="muted">Status menjadi basi setelah {{ config('printerhub.stale_after_minutes') }} menit tanpa laporan agent.</p>
    </div>
</div>

{{-- ===== Filter status cepat ===== --}}
<nav class="pl-pills" aria-label="Filter status printer">
    @foreach ($pills as [$value, $label, $count, $tone])
        <a class="pl-pill tone-{{ $tone }} {{ $activeStatus === $value ? 'is-active' : '' }}" href="{{ route('printers.index', $pillQuery($value)) }}" @if ($activeStatus === $value) aria-current="true" @endif>
            @if ($tone !== 'all')<i></i>@endif{{ $label }}<b>{{ number_format($count) }}</b>
        </a>
    @endforeach
</nav>

{{-- ===== Pencarian & filter site ===== --}}
<form method="GET" action="{{ route('printers.index') }}" class="pl-toolbar" role="search">
    <label class="pl-search">
        <x-icon name="search" :size="16" />
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari model, serial, IP, atau site" aria-label="Cari printer" data-global-search>
    </label>
    <label class="pl-site">
        <x-icon name="site" :size="16" />
        <select name="site" aria-label="Filter site">
            <option value="">Semua site</option>
            @foreach ($sites as $s)
                <option value="{{ $s->id }}" @selected(request('site') == $s->id)>{{ $s->name }}</option>
            @endforeach
        </select>
    </label>
    @if (request()->filled('status')) <input type="hidden" name="status" value="{{ request('status') }}"> @endif
    <div class="pl-toolbar-actions">
        <button type="submit">Terapkan</button>
        @if ($hasFilter) <a class="filter-reset" href="{{ route('printers.index') }}">Reset</a> @endif
    </div>
</form>

<div class="filter-summary pl-summary">
    <span>Menampilkan <strong>{{ $printers->count() }}</strong> dari <strong>{{ $stats['total'] }}</strong> printer</span>
    @if ($selectedSite) <span class="pl-tag">Site: {{ $selectedSite->name }}</span> @endif
    @if (request('q')) <span class="pl-tag">Cari: {{ request('q') }}</span> @endif
    <div class="results-actions">
        <a class="btn btn-secondary btn-sm btn-icon" href="{{ route('printers.export', request()->query()) }}"><x-icon name="download" :size="14" />Ekspor CSV</a>
        <div class="view-toggle" role="group" aria-label="Pilih tampilan daftar">
            <button type="button" class="view-btn" data-view="grid" aria-pressed="true"><x-icon name="grid" :size="14" />Kartu</button>
            <button type="button" class="view-btn" data-view="table" aria-pressed="false"><x-icon name="list" :size="14" />Tabel</button>
        </div>
    </div>
</div>

{{-- ===== Tampilan kartu ===== --}}
<div class="printer-view-grid">
@if ($printers->isNotEmpty())
    <div class="printer-grid">
    @foreach ($printers as $p)
        @php
            $r = $p->latestReading;
            $toner = $r?->lowestToner();
            $tonerPct = $toner !== null ? max(0, min(100, $toner)) : null;
            $tonerSupplies = collect($r?->supplies ?? [])->where('kind', 'toner')->filter(fn ($s) => ($s['pct'] ?? null) !== null)->take(4);
            $state = ! $p->is_online ? 'offline' : ($toner !== null && $toner <= $lowPct ? 'low' : 'ok');
            $stateLabel = ['ok' => 'Online', 'low' => 'Toner rendah', 'offline' => 'Offline'][$state];
            $stateFill = $toner === null ? 'var(--muted)' : ($toner <= $lowPct ? 'var(--bad)' : ($toner <= 30 ? 'var(--warn)' : 'var(--ok)'));
        @endphp
        <article class="pl-card" data-state="{{ $state }}">
            <header class="pl-card-head">
                <span class="pl-card-icon"><x-icon name="printer" :size="20" /></span>
                <div class="pl-card-title">
                    <h3><a href="{{ route('printers.show', $p) }}">{{ $p->model ?: 'Tanpa model' }}</a></h3>
                    <p>{{ $p->serial_number }}@if ($p->ip_address) &middot; {{ $p->ip_address }}@endif</p>
                </div>
                <span class="pl-state"><i></i>{{ $stateLabel }}</span>
            </header>

            <div class="pl-chips">
                <span class="pl-chip"><x-icon name="site" :size="13" />{{ $p->site->name }}</span>
                <span class="pl-chip">{{ $p->is_color ? 'Warna' : 'Hitam-putih' }}</span>
                @if ($p->is_stale) <span class="pl-chip is-warn">Agent tidak melapor</span> @endif
            </div>

            @if (! $p->is_online && $p->last_error)
                <p class="pl-alert">{{ \Illuminate\Support\Str::limit($p->last_error, 90) }}</p>
            @endif

            <div class="pl-toner">
                <div class="pl-toner-head">
                    <span>Toner terendah</span>
                    <strong style="color:{{ $toner !== null && $toner <= $lowPct ? 'var(--bad)' : 'var(--text)' }}">{{ $toner !== null ? $toner.'%' : '—' }}</strong>
                </div>
                @if ($tonerPct === null)
                    <span class="muted pl-nodata">Belum ada data toner</span>
                @elseif ($tonerSupplies->count() > 1)
                    <div class="pl-inks">
                        @foreach ($tonerSupplies as $s)
                            @php
                                $pct = max(0, min(100, (int) $s['pct']));
                                $ink = $tonerColor($s['name'] ?? null) ?? $stateFill;
                            @endphp
                            <div class="pl-ink {{ $pct <= $lowPct ? 'is-low' : '' }}" title="{{ $s['name'] ?? 'Toner' }}">
                                <span class="pl-ink-name"><i style="background:{{ $ink }}"></i>{{ $inkLabel($s['name'] ?? null) }}</span>
                                <span class="pl-ink-track" role="progressbar" aria-label="{{ $s['name'] ?? 'Toner' }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct }}"><span style="width:{{ $pct }}%;background:{{ $ink }}"></span></span>
                                <b>{{ $pct }}%</b>
                            </div>
                        @endforeach
                    </div>
                @else
                    <span class="pl-bar" role="progressbar" aria-label="Toner tersisa" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $tonerPct }}"><span style="width:{{ $tonerPct }}%;background:{{ $stateFill }}"></span></span>
                @endif
            </div>


            <dl class="pl-meta">
                <div>
                    <dt><x-icon name="clock" :size="13" />Terakhir online</dt>
                    <dd>@if ($p->last_online_at)<time datetime="{{ $p->last_online_at->toIso8601String() }}">{{ $p->last_online_at->diffForHumans() }}</time>@else Belum pernah @endif</dd>
                </div>
                <div>
                    <dt><x-icon name="activity" :size="13" />Total cetakan</dt>
                    <dd>{{ $r?->total_impressions !== null ? number_format($r->total_impressions) : '—' }}</dd>
                </div>
            </dl>
        </article>
    @endforeach
    </div>
@else
    <div class="dx-empty pl-empty">
        <span aria-hidden="true"><x-icon name="search" :size="20" /></span>
        <strong>Tidak ada printer yang cocok</strong>
        <p>Coba ubah kata kunci atau filter yang dipakai.</p>
        <a class="btn btn-secondary btn-sm" href="{{ route('printers.index') }}">Hapus semua filter</a>
    </div>
@endif
</div>

{{-- ===== Tampilan tabel ===== --}}
<div class="card printer-table-card printer-view-table">
    <div class="printer-table-heading"><strong>Printer</strong><span>{{ $printers->count() }} ditampilkan</span></div>
    <table class="printer-table">
        <thead><tr><th>Status</th><th>Printer</th><th>Site</th><th>Toner terendah</th><th>Terakhir online</th></tr></thead>
        <tbody>
        @forelse ($printers as $p)
            @php $r = $p->latestReading; @endphp
            @php $toner = $r?->lowestToner(); @endphp
            <tr class="printer-list-row">
                <td class="printer-status-cell">
                    <span class="badge {{ $p->is_online ? 'b-online' : 'b-offline' }}">{{ $p->is_online ? 'Online' : 'Offline' }}</span>
                    @if ($p->is_stale) <small class="printer-stale-note">Agent tidak melapor</small> @endif
                </td>
                <td class="printer-list-name"><a href="{{ route('printers.show', $p) }}">{{ $p->model ?: 'Tanpa model' }}</a><small>{{ $p->serial_number }}</small></td>
                <td class="printer-list-site"><span class="pl-chip">{{ $p->site->name }}</span></td>
                <td class="printer-list-toner">
                    @if ($toner !== null)
                        <span class="printer-toner-track" role="progressbar" aria-label="Toner tersisa" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ max(0, min(100, $toner)) }}"><span style="width:{{ max(0, min(100, $toner)) }}%;background:{{ $toner <= $lowPct ? 'var(--bad)' : ($toner <= 30 ? 'var(--warn)' : 'var(--ok)') }}"></span></span>
                        <strong>{{ $toner }}%</strong>
                    @else <span class="muted">Belum ada data</span> @endif
                </td>
                <td class="printer-last-online">
                    @if ($p->last_online_at)
                        <time datetime="{{ $p->last_online_at->toIso8601String() }}">{{ $p->last_online_at->format('d M Y, H:i') }}</time>
                        <small>{{ $p->last_online_at->diffForHumans() }}</small>
                    @else <span class="muted">Belum pernah online</span> @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="muted">Tidak ada printer yang cocok dengan filter ini. <a href="{{ route('printers.index') }}">Hapus semua filter</a></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
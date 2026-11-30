@extends('layouts.app')
@section('title', 'Perlu Ditangani - Printer Hub')
@section('eyebrow', 'PRIORITAS TEKNISI')

@section('content')
@php
    $activeStatus = (string) request('status', '');
    $hasFilter = request()->hasAny(['q', 'site', 'status']);
    $statusLabels = ['offline' => 'Offline', 'low' => 'Toner rendah', 'stale' => 'Data basi'];
    $filterUrl = fn (string $status) => route('printers.attention', array_filter([
        'q' => request('q'),
        'site' => request('site'),
        'status' => $status ?: null,
    ], fn ($value) => $value !== null && $value !== ''));
@endphp

<div class="page-intro">
    <div>
        <span class="eyebrow">PRIORITAS TEKNISI</span>
        <h1>Perlu ditangani</h1>
        <p class="muted">Printer offline, toner rendah, atau belum melapor selama {{ config('printerhub.stale_after_minutes') }} menit.</p>
    </div>
</div>

<nav class="pl-pills" aria-label="Filter status printer">
    <a class="pl-pill {{ $activeStatus === '' ? 'is-active' : '' }}" href="{{ $filterUrl('') }}" @if ($activeStatus === '') aria-current="true" @endif>
        Semua <b>{{ number_format($counts['all']) }}</b>
    </a>
    @foreach ($statusLabels as $key => $label)
        <a class="pl-pill tone-{{ $key === 'offline' ? 'bad' : 'warn' }} {{ $activeStatus === $key ? 'is-active' : '' }}" href="{{ $filterUrl($key) }}" @if ($activeStatus === $key) aria-current="true" @endif>
            <i></i>{{ $label }} <b>{{ number_format($counts[$key]) }}</b>
        </a>
    @endforeach
</nav>

<form method="GET" action="{{ route('printers.attention') }}" class="pl-toolbar" role="search">
    <label class="pl-search">
        <x-icon name="search" :size="16" />
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari model, serial, IP, atau site" aria-label="Cari printer" data-global-search>
    </label>
    <label class="pl-site">
        <x-icon name="site" :size="16" />
        <select name="site" aria-label="Filter site">
            <option value="">Semua site</option>
            @foreach ($sites as $site)
                <option value="{{ $site->id }}" @selected(request('site') == $site->id)>{{ $site->name }}</option>
            @endforeach
        </select>
    </label>
    <label class="pl-site">
        <select name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            @foreach ($statusLabels as $key => $label)
                <option value="{{ $key }}" @selected($activeStatus === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <div class="pl-toolbar-actions">
        <button type="submit">Terapkan filter</button>
        @if ($hasFilter)<a class="filter-reset" href="{{ route('printers.attention') }}">Reset</a>@endif
    </div>
</form>

<section class="card site-list-card">
    <div class="panel-heading site-list-heading">
        <div><h2>Daftar printer prioritas</h2><p class="muted">Urutan: offline, toner rendah, lalu data basi.</p></div>
        <span class="reading-count">{{ $items->count() }} dari {{ $counts['all'] }} perlu ditangani</span>
    </div>

    @if ($items->isNotEmpty())
        <div class="attention-list">
            @foreach ($items as $item)
                @php
                    $printer = $item['printer'];
                    $reasonText = collect($item['reasons'])->map(fn ($reason) => $statusLabels[$reason])->implode(' · ');
                    $dotClass = in_array('offline', $item['reasons'], true) ? 'dot-bad' : 'dot-warn';
                @endphp
                <a class="attention-item" href="{{ route('printers.show', $printer) }}">
                    <i class="status-dot {{ $dotClass }}" aria-hidden="true"></i>
                    <span class="attention-main">
                        <strong>{{ $printer->model ?: 'Printer tanpa model' }}</strong>
                        <small>{{ $item['site_name'] }} · {{ $printer->serial_number }}{{ $printer->ip_address ? ' · '.$printer->ip_address : '' }}</small>
                    </span>
                    <span class="attention-issue">{{ $reasonText }}@if ($item['toner'] !== null && in_array('low', $item['reasons'], true)) · {{ $item['toner'] }}%@endif</span>
                    <span class="attention-arrow" aria-hidden="true">→</span>
                </a>
            @endforeach
        </div>
    @elseif ($counts['all'] === 0)
        <div class="empty-state">
            <span aria-hidden="true">✓</span>
            <strong>Semua printer normal</strong>
            <p class="muted">Belum ada printer yang membutuhkan penanganan.</p>
        </div>
    @else
        <div class="empty-state">
            <span aria-hidden="true">⌕</span>
            <strong>Tidak ada hasil yang cocok</strong>
            <p class="muted">Ubah pencarian atau filter, lalu coba lagi.</p>
        </div>
    @endif
</section>
@endsection

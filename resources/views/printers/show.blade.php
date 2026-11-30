@extends('layouts.app')
@section('title', ($printer->model ?: $printer->serial_number).' - Printer Hub')
@section('eyebrow', 'DETAIL PRINTER')

@section('content')
@php
    $minToner = $reading?->lowestToner();
    $pState = ! $printer->is_online ? 'offline' : ($minToner !== null && $minToner <= $lowPct ? 'low' : 'ok');
    $pStateLabel = ['ok' => 'Online', 'low' => 'Online · toner rendah', 'offline' => 'Offline'][$pState];
    $inkColor = fn (?string $name) => match (true) {
        str_contains(strtolower((string) $name), 'cyan') => '#06b6d4',
        str_contains(strtolower((string) $name), 'magenta') => '#d946ef',
        str_contains(strtolower((string) $name), 'yellow') => '#eab308',
        str_contains(strtolower((string) $name), 'black') => '#64748b',
        default => null,
    };
    $levelColor = fn ($pct) => $pct <= $lowPct ? 'var(--bad)' : ($pct <= 30 ? 'var(--warn)' : 'var(--ok)');
    $isTeknisi = auth()->user()->isTeknisi();
    $validIp = $printer->ip_address && filter_var($printer->ip_address, FILTER_VALIDATE_IP) ? $printer->ip_address : null;
    $webUi = $validIp ? 'http://'.(str_contains($validIp, ':') ? '['.$validIp.']' : $validIp) : null;
@endphp

<div class="pd-toolbar">
    <a class="back-link" href="{{ route('printers.index') }}">&larr; Semua printer</a>
    {{-- Lembar billing satu halaman: PDF lewat dialog cetak browser, atau gambar PNG untuk WhatsApp. --}}
    <details class="pd-export" data-export-menu>
        <summary class="btn btn-secondary btn-sm btn-icon"><x-icon name="download" :size="14" />Ekspor billing</summary>
        <div class="pd-export-menu" role="menu">
            <a role="menuitem" href="{{ route('printers.billing', [$printer, 'aksi' => 'pdf']) }}" target="_blank" rel="noopener"><strong>PDF</strong><small>Satu halaman, simpan lewat dialog cetak</small></a>
            <a role="menuitem" href="{{ route('printers.billing', [$printer, 'aksi' => 'png']) }}" target="_blank" rel="noopener"><strong>Gambar (PNG)</strong><small>Siap dikirim lewat WhatsApp</small></a>
        </div>
    </details>
</div>

{{-- ===== Identitas ===== --}}
<section class="pd-head" data-state="{{ $pState }}">
    <div class="pd-head-main">
        <span class="pd-head-icon"><x-icon name="printer" :size="26" /></span>
        <div class="pd-head-title">
            <span class="eyebrow">DETAIL PRINTER</span>
            <h1>{{ $printer->model ?: 'Printer tanpa model' }}</h1>
            <p>{{ $printer->serial_number }} &middot; {{ $printer->site->name }}{{ $printer->ip_address ? ' · '.$printer->ip_address : '' }}</p>
            <div class="pd-head-pills">
                <span class="pd-state"><i></i>{{ $pStateLabel }}</span>
                @if ($printer->is_stale)
                    <span class="pl-chip is-warn">Data basi</span>
                @endif
                <span class="pl-chip">{{ $printer->is_color ? 'Warna' : 'Hitam-putih' }}</span>
            </div>
            @if ($isTeknisi && $validIp)
                <div class="pd-quick">
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="{{ $validIp }}">Salin IP</button>
                    <a class="btn btn-secondary btn-sm" href="{{ $webUi }}" target="_blank" rel="noopener noreferrer">Buka Web UI</a>
                </div>
            @endif
        </div>
    </div>
    @if (auth()->user()->isAdmin())
        <form method="POST" action="{{ route('printers.destroy', $printer) }}" onsubmit="return confirm('Hapus printer ini beserta seluruh riwayat meternya?')">
            @csrf @method('DELETE') <button class="btn-danger-soft danger-action" type="submit">Hapus printer</button>
        </form>
    @endif
</section>

@if (! $printer->is_online && $printer->last_error)
    <div class="pd-banner" role="alert"><strong>Penyebab offline</strong><span>{{ $printer->last_error }}</span></div>
@endif

@if ($isTeknisi)
    {{-- Teknisi di lapangan: status & toner dulu, lalu meter, pemakaian bulan ini, info perangkat. Grafik dan riwayat dilipat. --}}
    @if (! $printer->is_online)
        <div class="pd-banner is-stale" role="status">
            <strong>{{ $printer->is_stale ? 'Data basi' : 'Printer offline' }}</strong>
            <span>
                Angka di halaman ini
                @if ($reading) berasal dari pembacaan {{ $reading->read_at->diffForHumans() }} ({{ $reading->read_at->format('d M Y, H:i') }}) @else belum tersedia @endif
                dan mungkin bukan kondisi terkini.
            </span>
        </div>
    @endif

    @include('printers.partials.detail-supplies')
    @include('printers.partials.detail-meter')
    @include('printers.partials.detail-current-usage')
    @include('printers.partials.detail-facts')

    <details class="pd-fold">
        <summary><span>Grafik dan tabel pemakaian</span></summary>
        @include('printers.partials.detail-usage')
    </details>
    <details class="pd-fold">
        <summary><span>Riwayat pembacaan</span></summary>
        @include('printers.partials.detail-history')
    </details>
@else
    @include('printers.partials.detail-facts')
    @include('printers.partials.detail-meter')
    @include('printers.partials.detail-supplies')
    @include('printers.partials.detail-usage')
    @include('printers.partials.detail-history')
@endif
@endsection
@extends('layouts.app')
@section('title', 'Dashboard Teknisi - Printer Hub')
@section('eyebrow', 'DASHBOARD TEKNISI')

@section('content')
@php
    // Menu dashboard teknisi. "ready" = fungsinya sudah ada; sisanya masih placeholder.
    $tiles = [
        ['route' => 'teknisi.profile', 'icon' => 'user', 'title' => 'Profil', 'desc' => 'Data diri dan akun Anda.', 'ready' => false],
        ['route' => 'teknisi.sites', 'icon' => 'site', 'title' => 'Site', 'desc' => 'Daftar lokasi yang Anda layani.', 'ready' => false],
        ['route' => 'printers.index', 'icon' => 'printer', 'title' => 'Printer', 'desc' => 'Daftar printer, meter, dan statusnya.', 'ready' => true],
        ['route' => 'teknisi.reports', 'icon' => 'report', 'title' => 'Laporan', 'desc' => 'Terima aduan atau laporan dari teknisi.', 'ready' => false],
    ];
@endphp

<div class="page-intro">
    <div>
        <span class="eyebrow">DASHBOARD TEKNISI</span>
        <h1>Halo, {{ auth()->user()->name }}</h1>
        <p class="muted">Pilih menu untuk mulai bekerja.</p>
    </div>
</div>

<div class="td-tiles">
    @foreach ($tiles as $tile)
        <a class="td-tile" href="{{ route($tile['route']) }}">
            <span class="td-tile-icon"><x-icon :name="$tile['icon']" :size="22" /></span>
            <h2>{{ $tile['title'] }} @unless ($tile['ready'])<span class="td-soon">Segera hadir</span>@endunless</h2>
            <p>{{ $tile['desc'] }}</p>
        </a>
    @endforeach
</div>

<a class="td-shortcut" href="{{ route('printers.attention') }}">
    <span class="td-tile-icon"><x-icon name="activity" :size="18" /></span>
    <span><strong>Perlu ditangani</strong><small>Printer offline, toner rendah, atau data basi.</small></span>
    <span aria-hidden="true">&rarr;</span>
</a>
@endsection
@extends('layouts.app')
@section('title', 'Sites - Printer Hub')
@section('eyebrow', 'ADMINISTRASI')

@section('content')
<div class="page-intro">
    <div><span class="eyebrow">ADMINISTRASI / SITES</span><h1>Sites</h1><p class="muted">Kelola lokasi dan lihat agent di tiap site.</p></div>
    <a class="btn dashboard-action" href="{{ route('admin.sites.create') }}">+ Tambah site</a>
</div>

@if ($pendingCount > 0)
    <div class="alert">{{ $pendingCount }} agent menunggu persetujuan. <a href="{{ route('admin.agents.index') }}">Buka halaman Agent</a></div>
@endif

<section class="card site-list-card">
    <div class="panel-heading site-list-heading"><div><h2>Daftar site</h2></div><span class="reading-count">{{ $sites->count() }} site</span></div>
    <table class="site-table">
        <thead><tr><th>Site</th><th>Agent</th><th>Terakhir melapor</th><th class="num">Printer</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($sites as $site)
            <tr>
                <td class="site-name-cell"><strong>{{ $site->name }}</strong><small>{{ $site->agents->count() }} agent</small></td>
                <td data-label="Agent">
                    @forelse ($site->agents as $agent)
                        <div class="agent-line"><span>{{ $agent->displayName() }}</span><span class="badge {{ $agent->isOnline() ? 'b-online' : 'b-warn' }}">{{ $agent->isOnline() ? 'Online' : 'Tidak aktif' }}</span></div>
                    @empty
                        <span class="muted">Belum ada agent</span>
                    @endforelse
                </td>
                <td class="site-last-seen" data-label="Terakhir melapor">
                    @if ($site->last_seen_at)<time datetime="{{ $site->last_seen_at->toIso8601String() }}">{{ $site->last_seen_at->format('d M Y, H:i') }}</time><small>{{ $site->last_seen_at->diffForHumans() }}</small>
                    @else<span class="muted">Belum ada laporan</span>@endif
                </td>
                <td class="num" data-label="Printer"><span class="site-printer-count">{{ number_format($site->printers_count) }}</span></td>
                <td class="site-actions-cell">
                    <div class="site-row-actions">
                        <a class="site-printers-link" href="{{ route('printers.index', ['site' => $site->id]) }}">Lihat printer</a>
                        <a class="site-manage-link" href="{{ route('admin.sites.edit', $site) }}">Kelola <span aria-hidden="true">→</span></a>
                        <form method="POST" action="{{ route('admin.sites.destroy', $site) }}" onsubmit="return confirm('Hapus site ini beserta semua printer, pembacaan meter, riwayat pengiriman, dan koneksi {{ $site->agents->count() }} agent di dalamnya? Pindahkan agent lebih dulu jika masih dipakai. Tindakan ini permanen.');">
                            @csrf
                            @method('DELETE')
                            <button class="btn-danger-soft site-delete-button" type="submit">Hapus</button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="site-empty">Belum ada site. Tambahkan di sini, atau buat saat menyetujui agent.</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
@endsection
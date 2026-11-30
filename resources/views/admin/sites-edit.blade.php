@extends('layouts.app')
@section('title', 'Kelola '.$site->name.' - Printer Hub')
@section('eyebrow', 'ADMINISTRASI / SITE')

@section('content')
<div class="page-intro site-detail-intro">
    <div><span class="eyebrow">PENGELOLAAN SITE</span><h1>{{ $site->name }}</h1><p class="muted">Atur data lokasi dan lihat agent di dalamnya.</p></div>
    <a class="filter-reset" href="{{ route('admin.sites.index') }}">&larr; Kembali ke daftar site</a>
</div>

<div class="site-detail-grid">
    <section class="card site-settings-card">
        <div class="site-detail-heading"><span class="site-section-icon" aria-hidden="true"><x-icon name="sliders" :size="16" /></span><div><h2>Pengaturan site</h2><p class="muted">Informasi yang digunakan untuk mengenali lokasi ini.</p></div></div>
        <form method="POST" action="{{ route('admin.sites.update', $site) }}" class="site-settings-form">
            @csrf @method('PUT')
            <label>Nama site<input name="name" value="{{ old('name', $site->name) }}" required maxlength="255"></label>
            @error('name')<div class="err">{{ $message }}</div>@enderror
            <button type="submit">Simpan perubahan</button>
        </form>
        <div class="site-detail-meta"><span>Printer terdaftar</span><strong>{{ number_format($site->printers_count) }}</strong></div>
    </section>

    <section class="card site-connection-card">
        <div class="site-detail-heading"><span class="site-section-icon" aria-hidden="true"><x-icon name="plug" :size="16" /></span><div><h2>Agent di site ini</h2><p class="muted">Pemindahan agent dilakukan dari halaman Agent.</p></div></div>
        @forelse ($site->agents as $agent)
            <div class="agent-item">
                <div><strong>{{ $agent->displayName() }}</strong><small>Versi {{ $agent->agent_version ?: '—' }} · terakhir aktif {{ $agent->last_seen_at?->format('d M Y, H:i') ?? 'belum ada' }}</small></div>
                <span class="badge {{ $agent->isOnline() ? 'b-online' : 'b-warn' }}">{{ $agent->isOnline() ? 'Online' : 'Tidak aktif' }}</span>
            </div>
        @empty
            <p class="muted">Belum ada agent di site ini.</p>
        @endforelse
        <p><a class="site-manage-link" href="{{ route('admin.agents.index') }}">Kelola agent <span aria-hidden="true">→</span></a></p>
    </section>
</div>
@endsection
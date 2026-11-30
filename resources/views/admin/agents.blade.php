@extends('layouts.app')
@section('title', 'Agent - Printer Hub')
@section('eyebrow', 'ADMINISTRASI')

@section('content')
<div class="page-intro">
    <div><span class="eyebrow">ADMINISTRASI / AGENT</span><h1>Agent</h1><p class="muted">Setujui koneksi LocalPH dan atur site untuk tiap agent.</p></div>
</div>

@if ($errors->any())
    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
@endif

<section class="card site-list-card card-gap">
    <div class="panel-heading site-list-heading">
        <div><h2>Menunggu persetujuan</h2><p class="muted">Pilih site yang sudah ada atau buat site baru.</p></div>
        <span class="reading-count">{{ $pendingAgents->count() }} agent</span>
    </div>
    <table class="site-table">
        <thead><tr><th>Perangkat</th><th>IP terdeteksi</th><th>Terakhir terlihat</th><th>Persetujuan</th></tr></thead>
        <tbody>
        @forelse ($pendingAgents as $agent)
            <tr>
                <td class="site-name-cell"><strong>{{ $agent->displayName() }}</strong><small>ID {{ substr($agent->device_id, 0, 12) }} · versi {{ $agent->agent_version ?: '—' }}</small></td>
                <td data-label="IP terdeteksi">{{ $agent->source_ip ?: '—' }}</td>
                <td class="site-last-seen" data-label="Terakhir terlihat">{{ $agent->last_seen_at?->format('d M Y, H:i') ?? 'Baru terdaftar' }}</td>
                <td class="site-actions-cell">
                    <form method="POST" action="{{ route('admin.agents.approve', $agent) }}" class="agent-form">
                        @csrf
                        <select name="site_id" required aria-label="Site untuk {{ $agent->displayName() }}">
                            <option value="">Pilih site…</option>
                            <option value="new">+ Buat site baru</option>
                            @foreach ($sites as $site)<option value="{{ $site->id }}">{{ $site->name }}</option>@endforeach
                        </select>
                        <input name="new_site_name" maxlength="255" placeholder="Nama site baru (opsional)" aria-label="Nama site baru">
                        <button class="btn-sm" type="submit">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('admin.agents.reject', $agent) }}" class="agent-reject" onsubmit="return confirm('Tolak permintaan agent ini?');">
                        @csrf<button class="btn-danger-soft btn-sm" type="submit">Tolak</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="site-empty">Tidak ada agent yang menunggu persetujuan.</td></tr>
        @endforelse
        </tbody>
    </table>
</section>

<section class="card site-list-card">
    <div class="panel-heading site-list-heading">
        <div><h2>Agent terhubung</h2><p class="muted">Printer mengikuti site agent pada laporan berikutnya.</p></div>
        <span class="reading-count">{{ $agents->count() }} agent</span>
    </div>
    <table class="site-table">
        <thead><tr><th>Perangkat</th><th>Status</th><th>Terakhir aktif</th><th>Site</th></tr></thead>
        <tbody>
        @forelse ($agents as $agent)
            <tr>
                <td class="site-name-cell"><strong>{{ $agent->displayName() }}</strong><small>ID {{ substr($agent->device_id, 0, 12) }} · versi {{ $agent->agent_version ?: '—' }}</small></td>
                <td data-label="Status"><span class="badge {{ $agent->isOnline() ? 'b-online' : 'b-warn' }}">{{ $agent->isOnline() ? 'Online' : 'Tidak aktif' }}</span></td>
                <td class="site-last-seen" data-label="Terakhir aktif">
                    @if ($agent->last_seen_at){{ $agent->last_seen_at->format('d M Y, H:i') }}<small>{{ $agent->last_seen_at->diffForHumans() }}</small>@else<span class="muted">Belum ada</span>@endif
                </td>
                <td class="site-actions-cell">
                    <form method="POST" action="{{ route('admin.agents.move', $agent) }}" class="agent-form"
                        onsubmit="return confirm('Pindahkan agent ini? Printer yang dilaporkannya akan ikut ke site baru. Pastikan site tujuan sudah benar.');">
                        @csrf @method('PUT')
                        <select name="site_id" required aria-label="Site untuk {{ $agent->displayName() }}">
                            @foreach ($sites as $site)<option value="{{ $site->id }}" @selected($site->id === $agent->site_id)>{{ $site->name }}</option>@endforeach
                        </select>
                        <button class="btn-sm" type="submit">Pindahkan</button>
                    </form>
                    <form method="POST" action="{{ route('admin.agents.destroy', $agent) }}" class="agent-delete"
                        onsubmit="return confirm('Hapus agent ini dan cabut token API-nya? Site serta data printer tetap disimpan. Identitas agent ini tidak dapat mendaftar ulang.');">
                        @csrf @method('DELETE')
                        <button class="btn-danger-soft btn-sm" type="submit">Hapus agent</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="site-empty">Belum ada agent yang terhubung.</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
@endsection

@extends('layouts.app')
@section('title', 'Pengguna - Printer Hub')
@section('eyebrow', 'ADMINISTRASI')

@section('content')
<div class="page-intro">
    <div><span class="eyebrow">ADMINISTRASI / PENGGUNA</span><h1>Pengguna</h1><p class="muted">Atur akun dashboard dan peran aksesnya.</p></div>
    <a class="btn dashboard-action" href="{{ route('admin.users.create') }}">+ Tambah pengguna</a>
</div>

<section class="card site-list-card">
    <div class="panel-heading site-list-heading">
        <div><h2>Daftar pengguna</h2><p class="muted">Akun yang dapat masuk ke dashboard.</p></div>
        <span class="reading-count">{{ $users->count() }} akun</span>
    </div>
    <table class="site-table">
        <thead><tr><th>Pengguna</th><th>Peran</th><th>Dibuat</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse ($users as $user)
            <tr>
                <td class="user-main-cell">
                    <div class="user-cell">
                        <span class="user-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                        <span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span>
                    </div>
                </td>
                <td data-label="Peran"><span class="badge {{ $user->role === 'admin' ? 'b-brand' : 'b-muted' }}">{{ $user->role }}</span></td>
                <td class="site-last-seen" data-label="Dibuat">{{ $user->created_at?->format('d M Y, H:i') }}</td>
                <td class="site-actions-cell">
                    <a class="site-manage-link" href="{{ route('admin.users.edit', $user) }}" aria-label="Edit {{ $user->name }}">Edit</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="site-empty">Belum ada pengguna.</td></tr>
        @endforelse
        </tbody>
    </table>
</section>
@endsection
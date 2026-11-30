@extends('layouts.app')
@section('title', 'Edit Pengguna - Printer Hub')
@section('eyebrow', 'ADMINISTRASI / PENGGUNA')

@section('content')
<div class="page-intro">
    <div>
        <span class="eyebrow">ADMINISTRASI / PENGGUNA</span>
        <h1>Edit pengguna</h1>
        <p class="muted">Perbarui nama, email, peran, atau kata sandi akun.</p>
    </div>
    <a class="filter-reset" href="{{ route('admin.users.index') }}">&larr; Kembali ke pengguna</a>
</div>

<section class="card admin-form-card form-card-wide">
    <h2>{{ $user->name }}</h2>
    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="user-create-form" onsubmit="return confirm('Simpan perubahan pengguna ini?')">
        @csrf
        @method('PUT')

        <label>Nama
            <input name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
        </label>
        @error('name') <div class="err">{{ $message }}</div> @enderror

        <label>Email
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
        </label>
        @error('email') <div class="err">{{ $message }}</div> @enderror

        <label>Peran
            <select name="role" required>
                <option value="admin" @selected(old('role', $user->role) === 'admin')>Admin</option>
                <option value="teknisi" @selected(old('role', $user->role) === 'teknisi')>Teknisi</option>
            </select>
        </label>
        @error('role') <div class="err">{{ $message }}</div> @enderror

        <label>Kata sandi baru <span class="muted">(kosongkan bila tidak diubah)</span>
            <input type="password" name="password" minlength="8" autocomplete="new-password">
        </label>
        @error('password') <div class="err">{{ $message }}</div> @enderror

        <label>Ulangi kata sandi baru
            <input type="password" name="password_confirmation" minlength="8" autocomplete="new-password">
        </label>

        <div class="row row-end">
            <a class="filter-reset" href="{{ route('admin.users.index') }}">Batal</a>
            <button type="submit">Simpan pengguna</button>
        </div>
    </form>
</section>
@endsection

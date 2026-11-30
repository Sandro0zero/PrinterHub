@extends('layouts.app')
@section('title', 'Tambah Pengguna - Printer Hub')
@section('eyebrow', 'ADMINISTRASI / PENGGUNA')

@section('content')
<div class="page-intro">
    <div>
        <span class="eyebrow">ADMINISTRASI / PENGGUNA</span>
        <h1>Tambah pengguna</h1>
        <p class="muted">Buat akun untuk admin atau teknisi Printer Hub.</p>
    </div>
    <a class="filter-reset" href="{{ route('admin.users.index') }}">&larr; Kembali ke pengguna</a>
</div>

<section class="card admin-form-card form-card-wide">
    <h2>Informasi akun</h2>
    <form method="POST" action="{{ route('admin.users.store') }}" class="user-create-form">
        @csrf

        <label>Nama
            <input name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" autofocus>
        </label>
        @error('name') <div class="err">{{ $message }}</div> @enderror

        <label>Email
            <input type="email" name="email" value="{{ old('email') }}" required maxlength="255" autocomplete="email">
        </label>
        @error('email') <div class="err">{{ $message }}</div> @enderror

        <label>Peran
            <select name="role" required>
                <option value="admin" @selected(old('role', 'teknisi') === 'admin')>Admin</option>
                <option value="teknisi" @selected(old('role', 'teknisi') === 'teknisi')>Teknisi</option>
            </select>
        </label>
        @error('role') <div class="err">{{ $message }}</div> @enderror

        <label>Kata sandi
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
        </label>
        @error('password') <div class="err">{{ $message }}</div> @enderror

        <label>Ulangi kata sandi
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
        </label>

        <div class="row row-end">
            <a class="filter-reset" href="{{ route('admin.users.index') }}">Batal</a>
            <button type="submit">Buat pengguna</button>
        </div>
    </form>
</section>
@endsection

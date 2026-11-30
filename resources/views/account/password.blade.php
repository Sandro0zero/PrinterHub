@extends('layouts.app')
@section('title', 'Ganti Kata Sandi - Printer Hub')
@section('eyebrow', 'AKUN')

@section('content')
<div class="page-intro">
    <div><span class="eyebrow">AKUN / KEAMANAN</span><h1>Ganti kata sandi</h1><p class="muted">Gunakan kata sandi baru minimal 8 karakter.</p></div>
</div>

<section class="card admin-form-card form-card">
    <h2>Kata sandi</h2>
    <form method="POST" action="{{ route('account.password.update') }}" class="stack-form">
        @csrf @method('PUT')
        <label>Kata sandi saat ini<input type="password" name="current_password" required autocomplete="current-password"></label>
        @error('current_password') <div class="err">{{ $message }}</div> @enderror
        <label>Kata sandi baru<input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
        @error('password') <div class="err">{{ $message }}</div> @enderror
        <label>Ulangi kata sandi baru<input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"></label>
        <div class="row row-end">
            <button type="submit">Simpan kata sandi</button>
        </div>
    </form>
</section>
@endsection
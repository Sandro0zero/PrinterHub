@extends('layouts.app')
@section('title', 'Masuk - Printer Hub')
@section('bare', '1')

@section('content')
<div class="login-shell">
    <aside class="login-hero">
        <div class="login-brand">
            <span class="brand-mark">PH</span>
            <span><strong>Printer Hub</strong><small>MONITORING SYSTEM</small></span>
        </div>

        <div class="hero-copy">
            <span class="hero-eyebrow">DASHBOARD OPERASIONAL</span>
            <h2>Pantau semua printer kantor dalam satu tempat.</h2>
            <p>Lihat status, sisa toner, dan pemakaian cetak dari setiap site secara langsung.</p>
            <ul class="hero-points">
                <li><span><x-icon name="activity" :size="16" /></span>Status online dan offline secara real-time</li>
                <li><span><x-icon name="droplet" :size="16" /></span>Peringatan toner rendah lebih awal</li>
                <li><span><x-icon name="trend" :size="16" /></span>Grafik pemakaian harian hingga bulanan</li>
            </ul>
        </div>

        <div class="hero-preview" aria-hidden="true">
            <div class="preview-head"><span>Toner printer</span><span class="preview-pill">Online</span></div>
            <div class="preview-row"><span>Black</span><span class="preview-track"><span class="fill-black"></span></span><b>82%</b></div>
            <div class="preview-row"><span>Cyan</span><span class="preview-track"><span class="fill-cyan"></span></span><b>64%</b></div>
            <div class="preview-row"><span>Magenta</span><span class="preview-track"><span class="fill-magenta"></span></span><b>47%</b></div>
            <div class="preview-row"><span>Yellow</span><span class="preview-track"><span class="fill-yellow"></span></span><b>71%</b></div>
            <span class="preview-note">Contoh tampilan data toner</span>
        </div>
    </aside>

    <section class="login-panel">
        <button type="button" class="theme-toggle login-theme" data-theme-toggle aria-label="Ganti tema" aria-pressed="false"><span data-theme-icon aria-hidden="true"><x-icon name="moon" :size="16" class="icon-moon" /><x-icon name="sun" :size="16" class="icon-sun" /></span><span class="theme-label" data-theme-label>Mode gelap</span></button>

        <div class="login-box">
            <h1>Masuk</h1>
            <p class="muted auth-lead">Gunakan akun Printer Hub Anda untuk melanjutkan.</p>

            @if (session('status')) <div class="alert">{{ session('status') }}</div> @endif

            <form method="POST" action="{{ route('login') }}" class="login-form">
                @csrf
                <label>Email
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" placeholder="nama@perusahaan.id">
                </label>
                @error('email') <div class="err">{{ $message }}</div> @enderror

                <label>Kata sandi
                    <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••">
                </label>
                @error('password') <div class="err">{{ $message }}</div> @enderror

                <label class="login-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ingat saya di perangkat ini</label>

                <button type="submit" class="login-submit">Masuk</button>
            </form>
        </div>
        <p class="login-foot">Printer Hub &middot; Dashboard operasional</p>
    </section>
</div>
@endsection
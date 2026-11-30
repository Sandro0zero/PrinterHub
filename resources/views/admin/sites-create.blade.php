@extends('layouts.app')
@section('title', 'Tambah Site - Printer Hub')
@section('eyebrow', 'ADMINISTRASI')

@section('content')
<div class="page-intro">
    <div><span class="eyebrow">ADMINISTRASI / SITES</span>
        <h1>Tambah site</h1><p class="muted">Daftarkan lokasi kantor.</p></div>
    <a class="filter-reset" href="{{ route('admin.sites.index') }}">&larr; Kembali ke Sites</a>
</div>

<section class="card admin-form-card form-card-wide">
    <h2>Informasi site</h2>
    <form method="POST" action="{{ route('admin.sites.store') }}" class="site-create-form">
        @csrf
        <label>Nama site<input name="name" value="{{ old('name') }}" required maxlength="255" autofocus></label>
        @error('name') <div class="err">{{ $message }}</div> @enderror
        <p class="muted">Setelah site dibuat, pilih site ini saat menyetujui atau memindahkan agent di halaman Agent.</p>
        <div class="row row-end">
            <a class="filter-reset" href="{{ route('admin.sites.index') }}">Batal</a>
            <button type="submit">Buat site</button>
        </div>
    </form>
</section>
@endsection
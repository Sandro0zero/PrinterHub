@extends('layouts.app')
@section('title', $heading.' - Printer Hub')
@section('eyebrow', $eyebrow)

@section('content')
<div class="page-intro">
    <div>
        <span class="eyebrow">TEKNISI / {{ $eyebrow }}</span>
        <h1>{{ $heading }}</h1>
    </div>
    <a class="btn btn-secondary btn-sm" href="{{ route('teknisi.dashboard') }}">&larr; Dashboard</a>
</div>

<section class="card">
    <div class="dx-empty">
        <span><x-icon :name="$icon" :size="20" /></span>
        <strong>Segera hadir</strong>
        <p>{{ $description }}</p>
    </div>
</section>
@endsection
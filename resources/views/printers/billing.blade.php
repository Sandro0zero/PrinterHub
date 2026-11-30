@php
    $fmt = fn (?int $value) => $value === null ? '—' : number_format($value);
    $isOnline = $printer->is_online;
    // Model dari agent kadang berisi versi firmware setelah ";" (mis. "FUJI XEROX ApeosPort-IV C4470 ;ESS1.104.23,IOT ...").
    // Nama model dijadikan judul, sisanya tampil kecil supaya judul tidak memanjang.
    [$modelName, $modelDetail] = array_pad(explode(';', (string) $printer->model, 2), 2, '');
    $modelName = trim($modelName) !== '' ? trim($modelName) : 'Printer tanpa model';
    $modelDetail = trim($modelDetail) !== '' ? trim($modelDetail) : null;
    $fileBase = 'billing-'.preg_replace('/[^A-Za-z0-9_-]/', '_', $printer->serial_number).'-'.$generatedAt->format('Ymd');
    $readAt = $reading?->read_at?->copy()->locale('id');
    $statusCheckedAt = $printer->status_checked_at?->copy()->locale('id');

    // Penanda data basi: printer offline, atau agent berhenti melapor (status "online" tetapi laporannya sudah lama).
    // Pada kedua kasus angka berasal dari pembacaan terakhir dan mungkin bukan kondisi terkini.
    $staleMessage = null;
    if (! $reading) {
        $staleTitle = 'Belum ada data';
        $staleMessage = 'Belum ada pembacaan meter untuk printer ini.';
    } elseif ($printer->is_stale) {
        $staleTitle = 'Data basi';
        $staleMessage = 'Agent tidak melapor sejak '.($statusCheckedAt?->isoFormat('D MMMM YYYY, HH:mm') ?? 'waktu yang tidak diketahui').'. Angka berasal dari pembacaan '.$readAt->diffForHumans().' dan mungkin bukan kondisi terkini.';
    } elseif (! $isOnline) {
        $staleTitle = 'Data basi';
        $staleMessage = 'Printer offline. Angka berasal dari pembacaan '.$readAt->diffForHumans().' dan mungkin bukan kondisi terkini.';
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    {{-- Judul dokumen menjadi nama file bawaan saat "Simpan sebagai PDF". --}}
    <title>{{ $fileBase }}</title>
    <style id="bs-css">
        /* Gaya lembar dikurung di .bs-sheet dan tidak bergantung pada body/CSS aplikasi,
           karena blok ini juga disalin ke dalam gambar PNG (jangan memakai karakter ampersand atau kurang-dari di komentar/CSS). */
        .bs-sheet { --ink:#141a2b; --muted:#667085; --line:#e4e8f0; --brand:#3b5bdb; --ok:#15803d; --okbg:#dcfce7; --bad:#b91c1c; --badbg:#fee2e2; --warn:#b45309; --warnbg:#fef3c7;
            box-sizing:border-box; width:720px; padding:32px 36px 26px; color:var(--ink); background:#fff; border:1px solid var(--line); border-radius:14px;
            font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif; font-size:14px; line-height:1.45; }
        .bs-sheet *, .bs-sheet *::before, .bs-sheet *::after { box-sizing:border-box; }
        .bs-sheet h1, .bs-sheet h2, .bs-sheet p, .bs-sheet dl, .bs-sheet dd { margin:0; }
        .bs-top { display:flex; align-items:center; justify-content:space-between; gap:16px; padding-bottom:18px; border-bottom:2px solid var(--ink); }
        .bs-brand { display:flex; align-items:center; gap:12px; }
        .bs-mark { display:inline-flex; align-items:center; justify-content:center; width:38px; height:38px; border-radius:10px; color:#fff; background:var(--brand); font-size:14px; font-weight:800; letter-spacing:.02em; }
        .bs-brand b { display:block; font-size:16px; letter-spacing:-.01em; }
        .bs-brand small { display:block; color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.09em; text-transform:uppercase; }
        .bs-status { display:inline-flex; align-items:center; gap:8px; padding:5px 14px; border-radius:99px; font-size:13px; font-weight:800; }
        .bs-status i { display:inline-block; width:9px; height:9px; border-radius:50%; background:currentColor; }
        .bs-status.is-online { color:var(--ok); background:var(--okbg); }
        .bs-status.is-offline { color:var(--bad); background:var(--badbg); }
        .bs-title { padding:20px 0 16px; }
        .bs-title h1 { font-size:26px; line-height:1.2; letter-spacing:-.03em; overflow-wrap:anywhere; }
        .bs-title .bs-fw { margin-top:6px; color:var(--muted); font-size:11px; line-height:1.4; overflow-wrap:anywhere; }
        .bs-stale { display:flex; gap:12px; align-items:flex-start; margin-bottom:16px; padding:12px 16px; color:var(--warn); background:var(--warnbg); border:1.5px solid var(--warn); border-radius:12px; }
        .bs-stale strong { flex:none; padding:2px 10px; color:#fff; background:var(--warn); border-radius:6px; font-size:12px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; white-space:nowrap; }
        .bs-stale span { font-size:13px; font-weight:600; line-height:1.5; }
        .bs-info { display:grid; grid-template-columns:minmax(0,.85fr) minmax(0,1fr) minmax(0,1.35fr); gap:14px 20px; padding:14px 0 18px; border-bottom:1px solid var(--line); }
        .bs-info dt, .bs-label { color:var(--muted); font-size:11px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; }
        .bs-info dd { margin-top:3px; font-size:14px; font-weight:650; overflow-wrap:anywhere; }
        .bs-block { padding-top:18px; }
        .bs-block h2 { margin-bottom:10px; font-size:13px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
        .bs-block h2 small { margin-left:6px; color:var(--muted); font-size:12px; font-weight:600; letter-spacing:0; text-transform:none; }
        .bs-grid { display:grid; gap:12px; }
        .bs-grid.cols-2 { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .bs-cell { padding:14px 16px; background:#f7f8fc; border:1px solid var(--line); border-radius:12px; }
        .bs-cell.is-main { background:#eef2ff; border-color:#c7d2fe; }
        .bs-num { display:block; margin-top:4px; font-size:30px; font-weight:800; line-height:1.1; letter-spacing:-.03em; font-variant-numeric:tabular-nums; }
        .bs-unit { color:var(--muted); font-size:12px; }
        .bs-note { margin-top:10px; padding:9px 12px; color:var(--warn); background:var(--warnbg); border-radius:10px; font-size:13px; font-weight:600; }
        .bs-muted { color:var(--muted); font-size:13px; }
        .bs-foot { display:flex; justify-content:space-between; gap:12px; margin-top:22px; padding-top:12px; color:var(--muted); border-top:1px solid var(--line); font-size:11.5px; }

        /* Halaman web (bukan bagian lembar) */
        .bs-page { margin:0; padding:0 12px 40px; color:#141a2b; background:#eef0f5; font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif; }
        .bs-toolbar { display:flex; flex-wrap:wrap; align-items:center; gap:8px; max-width:720px; margin:0 auto; padding:16px 0 14px; }
        .bs-toolbar .bs-spacer { flex:1; }
        .bs-btn { display:inline-flex; align-items:center; justify-content:center; min-height:40px; padding:8px 16px; color:#141a2b; background:#fff; border:1px solid #d5dae6; border-radius:10px; font:inherit; font-size:14px; font-weight:650; text-decoration:none; cursor:pointer; }
        .bs-btn:hover { border-color:#3b5bdb; color:#3b5bdb; }
        .bs-btn.is-primary { color:#fff; background:#3b5bdb; border-color:#3b5bdb; }
        .bs-btn.is-primary:hover { color:#fff; background:#2f4bc0; }
        .bs-btn[disabled] { opacity:.55; cursor:progress; }
        .bs-btn[hidden] { display:none; }
        .bs-msg { max-width:720px; min-height:20px; margin:0 auto 10px; color:#667085; font-size:13px; }
        .bs-stage { max-width:720px; margin:0 auto; }
        .bs-fit { width:720px; transform-origin:top left; box-shadow:0 6px 24px rgb(16 24 40 / .12); border-radius:14px; }

        @media (max-width: 480px) { .bs-toolbar .bs-btn { flex:1 1 45%; } }

        @page { size:A4 portrait; margin:12mm; }
        @media print {
            html, body.bs-page { background:#fff; padding:0; }
            .bs-toolbar, .bs-msg { display:none; }
            .bs-stage { max-width:none; height:auto !important; }
            .bs-fit { width:auto; transform:none !important; box-shadow:none; border-radius:0; }
            .bs-sheet { width:auto; border:0; border-radius:0; padding:0; break-inside:avoid; page-break-inside:avoid; }
            .bs-sheet, .bs-sheet * { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
        }
    </style>
</head>
<body class="bs-page">
    <div class="bs-toolbar">
        <a class="bs-btn" href="{{ route('printers.show', $printer) }}">&larr; Kembali</a>
        <span class="bs-spacer"></span>
        <button type="button" class="bs-btn" data-bs-print>Cetak / simpan PDF</button>
        <button type="button" class="bs-btn is-primary" data-bs-png disabled>Unduh PNG</button>
        <button type="button" class="bs-btn" data-bs-share hidden>Bagikan</button>
    </div>
    <p class="bs-msg" data-bs-msg role="status" aria-live="polite"></p>

    <div class="bs-stage" data-bs-stage>
        <div class="bs-fit" data-bs-fit>
            <article class="bs-sheet" id="billing-sheet" data-filename="{{ $fileBase }}">
                <header class="bs-top">
                    <div class="bs-brand">
                        <span class="bs-mark">PH</span>
                        <div><b>Printer Hub</b><small>Lembar billing printer</small></div>
                    </div>
                    <span class="bs-status {{ $isOnline ? 'is-online' : 'is-offline' }}"><i></i>{{ $isOnline ? 'Online' : 'Offline' }}</span>
                </header>

                <div class="bs-title">
                    <h1>{{ $modelName }}</h1>
                    @if ($modelDetail)
                        <p class="bs-fw">{{ $modelDetail }}</p>
                    @endif
                </div>

                @if ($staleMessage)
                    <div class="bs-stale" role="note" data-bs="stale"><strong>{{ $staleTitle }}</strong><span>{{ $staleMessage }}</span></div>
                @endif

                <dl class="bs-info">
                    <div><dt>Nomor seri</dt><dd>{{ $printer->serial_number }}</dd></div>
                    <div><dt>Site</dt><dd>{{ $printer->site->name }}</dd></div>
                    <div><dt>Waktu pembacaan</dt><dd>{{ $readAt ? $readAt->isoFormat('D MMMM YYYY, HH:mm')."\u{00A0}".$readAt->format('T') : 'Belum ada' }}</dd></div>
                </dl>

                <section class="bs-block">
                    <h2>Meter pembacaan terakhir</h2>
                    @if ($reading)
                        <div class="bs-grid cols-2">
                            <div class="bs-cell is-main"><span class="bs-label">Total cetakan</span><span class="bs-num" data-bs="total">{{ $fmt($reading->total_impressions) }}</span><span class="bs-unit">Seluruh halaman</span></div>
                            <div class="bs-cell"><span class="bs-label">Hitam-putih</span><span class="bs-num" data-bs="bw">{{ $fmt($reading->bw_impressions) }}</span><span class="bs-unit">Cetakan monokrom</span></div>
                            @if ($printer->is_color)
                                <div class="bs-cell"><span class="bs-label">Color Large</span><span class="bs-num" data-bs="color-large">{{ $fmt($reading->colorLargeImpressions()) }}</span><span class="bs-unit">Cetakan ukuran besar</span></div>
                                <div class="bs-cell"><span class="bs-label">Warna</span><span class="bs-num" data-bs="color">{{ $fmt($reading->color_impressions) }}</span><span class="bs-unit">Cetakan berwarna</span></div>
                            @endif
                        </div>
                    @else
                        <p class="bs-muted">Belum ada pembacaan meter untuk printer ini.</p>
                    @endif
                </section>

                <section class="bs-block">
                    <h2>Pemakaian periode berjalan<small>{{ $periodLabel }}</small></h2>
                    @if ($usage === null)
                        <p class="bs-muted" data-bs="usage-empty">Belum ada pembacaan pada {{ $periodLabel }}.</p>
                    @elseif ($usage['anomaly'] === 'counter_reset')
                        <p class="bs-note" data-bs="usage-note">Meter turun (reset atau ganti board), selisih pemakaian tidak dihitung.</p>
                    @elseif ($usage['baseline'] || $usage['total'] === null)
                        <p class="bs-muted" data-bs="usage-empty">Titik awal, belum ada pembacaan sebelumnya sebagai pembanding.</p>
                    @else
                        <div class="bs-grid cols-2">
                            <div class="bs-cell is-main"><span class="bs-label">Total</span><span class="bs-num" data-bs="usage-total">{{ $fmt($usage['total']) }}</span><span class="bs-unit">halaman</span></div>
                            <div class="bs-cell"><span class="bs-label">Hitam-putih</span><span class="bs-num" data-bs="usage-bw">{{ $fmt($usage['bw']) }}</span><span class="bs-unit">halaman</span></div>
                            @if ($printer->is_color)
                                <div class="bs-cell"><span class="bs-label">Color Large</span><span class="bs-num" data-bs="usage-color-large">{{ $fmt($usage['color_large']) }}</span><span class="bs-unit">halaman</span></div>
                                <div class="bs-cell"><span class="bs-label">Warna</span><span class="bs-num" data-bs="usage-color">{{ $fmt($usage['color']) }}</span><span class="bs-unit">halaman</span></div>
                            @endif
                        </div>
                        @if ($usage['anomaly'] === 'spike')
                            <p class="bs-note" data-bs="usage-note">Lonjakan tak wajar, periksa meter sebelum dipakai untuk penagihan.</p>
                        @endif
                    @endif
                    <p class="bs-muted" style="margin-top:8px">Selisih meter sampai pembacaan terakhir bulan ini terhadap akhir bulan sebelumnya.</p>
                </section>

                <footer class="bs-foot">
                    <span>Dibuat {{ $generatedAt->copy()->locale('id')->isoFormat('D MMMM YYYY, HH:mm') }} {{ $generatedAt->format('T') }}</span>
                    <span>Printer Hub</span>
                </footer>
            </article>
        </div>
    </div>

    <script>window.BILLING_AUTO = @json($autoAction);</script>
    <script src="{{ asset('js/billing-sheet.js') }}?v={{ @filemtime(public_path('js/billing-sheet.js')) }}"></script>
</body>
</html>
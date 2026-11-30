<?php

return [
    // Printer dianggap offline bila agent tidak melapor lebih lama dari ini
    // (agent default melapor tiap 5 menit).
    'stale_after_minutes' => (int) env('PRINTERHUB_STALE_AFTER_MINUTES', 45),

    // Toner di bawah persen ini ditandai "hampir habis" di dashboard.
    'low_toner_pct' => (int) env('PRINTERHUB_LOW_TONER_PCT', 15),

    // Jendela deduplikasi payload sebelum catatan idempotensi dibersihkan.
    'payload_retention_days' => (int) env('PRINTERHUB_PAYLOAD_RETENTION_DAYS', 180),

    // Pemetaan label baris "billing" dari agent -> kolom meter. Huruf kecil, tanpa spasi tepi.
    'labels' => [
        'total' => ['total impressions', 'total halaman'],
        'black' => ['black impressions'],
        // Color Impressions sudah mencakup Color Large; Large hanya rincian.
        'color' => ['color impressions'],
    ],

    // Penanda anomali pemakaian: selisih per hari di atas angka ini dianggap lonjakan.
    'anomaly' => [
        'max_per_day' => (int) env('PRINTERHUB_ANOMALY_MAX_PER_DAY', 30000),
    ],
];

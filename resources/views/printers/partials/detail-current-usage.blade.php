{{-- ===== Pemakaian bulan ini vs bulan lalu (teknisi) ===== --}}
@php
    $cuRows = [
        ['Bulan ini', $currentUsage['current_label'], $currentUsage['current'], 'current'],
        ['Bulan lalu', $currentUsage['previous_label'], $currentUsage['previous'], 'previous'],
    ];
@endphp
<section class="dx-panel pd-cu" aria-labelledby="current-usage-title">
    <div class="dx-panel-head">
        <div>
            <span class="eyebrow">PEMAKAIAN</span>
            <h2 id="current-usage-title">Bulan ini dan bulan lalu</h2>
            <p>Selisih meter antar akhir periode, sama dengan perhitungan pada tabel pemakaian.</p>
        </div>
    </div>
    <div class="pd-cu-grid">
        @foreach ($cuRows as [$title, $label, $row, $key])
            <div class="pd-cu-col" data-cu-period="{{ $key }}">
                <span class="pd-cu-title">{{ $title }}<small>{{ $label }}</small></span>
                @if ($row === null)
                    <p class="muted pd-na">Belum ada pembacaan pada bulan ini.</p>
                @elseif ($row['anomaly'] === 'counter_reset')
                    <p class="pd-cu-note">Meter turun (reset atau ganti board), selisih tidak dihitung.</p>
                @elseif ($row['baseline'] || $row['total'] === null)
                    <p class="muted pd-na">Titik awal, belum ada pembacaan sebelumnya sebagai pembanding.</p>
                @else
                    <strong class="pd-cu-total" data-cu="{{ $key }}-total">{{ number_format($row['total']) }}</strong>
                    <span class="pd-cu-unit">halaman</span>
                    <dl class="pd-cu-split">
                        <div><dt>Hitam-putih</dt><dd>{{ $row['bw'] !== null ? number_format($row['bw']) : '—' }}</dd></div>
                        @if ($printer->is_color)
                            <div><dt>Warna</dt><dd>{{ $row['color'] !== null ? number_format($row['color']) : '—' }}</dd></div>
                        @endif
                    </dl>
                    @if ($row['anomaly'] === 'spike')
                        <p class="pd-cu-note">Lonjakan tak wajar, periksa meter.</p>
                    @endif
                @endif
            </div>
        @endforeach
    </div>
</section>
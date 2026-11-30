{{-- ===== Ringkasan meter ===== --}}
<section class="dx-panel pd-meter" aria-labelledby="latest-reading-title">
    <div class="dx-panel-head">
        <div>
            <span class="eyebrow">RINGKASAN METER</span>
            <h2 id="latest-reading-title">Pembacaan terakhir</h2>
        </div>
        @if ($reading)
            <time class="pd-time" datetime="{{ $reading->read_at->toIso8601String() }}">
                <strong>{{ $reading->read_at->format('d M Y, H:i') }}</strong>
                <span>{{ $reading->read_at->diffForHumans() }}</span>
            </time>
        @endif
    </div>
    @if ($reading)
        <div class="pd-metrics">
            <div class="pd-metric is-total">
                <span>Total cetakan</span>
                <strong>{{ $reading->total_impressions !== null ? number_format($reading->total_impressions) : '—' }}</strong>
                <small>Seluruh halaman</small>
            </div>
            <div class="pd-metric">
                <span><i class="pd-key" style="background:#64748b"></i>Hitam-putih</span>
                <strong>{{ $reading->bw_impressions !== null ? number_format($reading->bw_impressions) : '—' }}</strong>
                <small>Cetakan monokrom</small>
            </div>
            <div class="pd-metric">
                <span>Color Large</span>
                <strong>{{ $reading->colorLargeImpressions() !== null ? number_format($reading->colorLargeImpressions()) : '—' }}</strong>
                <small>Cetakan ukuran besar</small>
            </div>
            @if ($printer->is_color)
                <div class="pd-metric">
                    <span><i class="pd-key" style="background:#a855f7"></i>Warna</span>
                    <strong>{{ $reading->color_impressions !== null ? number_format($reading->color_impressions) : '—' }}</strong>
                    <small>Cetakan berwarna</small>
                </div>
            @endif
        </div>
    @else
        <div class="dx-empty"><span><x-icon name="clock" :size="20" /></span><strong>Belum ada pembacaan</strong><p>Belum ada pembacaan meter untuk printer ini.</p></div>
    @endif
</section>
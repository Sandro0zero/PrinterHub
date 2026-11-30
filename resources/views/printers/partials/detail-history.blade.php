{{-- ===== Riwayat pembacaan ===== --}}
<section class="dx-panel pd-history" aria-labelledby="reading-history-title">
    <div class="dx-panel-head">
        <div>
            <h2 id="reading-history-title">Riwayat pembacaan</h2>
            <p>Meter dan level toner pada laporan terbaru printer.</p>
        </div>
        <span class="pl-chip">{{ count($history) }} laporan</span>
    </div>
    <div class="pd-table-wrap">
    <table class="pd-table">
        <thead><tr>
            <th>Waktu</th><th class="num">Total</th><th class="num">B/W</th>
            @if ($printer->is_color)
                <th class="num">Warna</th><th class="num">Color Large</th>
            @endif
            <th class="num">Toner min.</th>
        </tr></thead>
        <tbody>
        @forelse ($history as $h)
            <tr class="{{ $loop->first ? 'is-latest' : '' }}">
                <td>
                    <time datetime="{{ $h->read_at->toIso8601String() }}"><strong>{{ $h->read_at->format('d M Y H:i') }}</strong></time>
                    <small class="pd-sub">{{ $h->read_at->diffForHumans() }}</small>
                </td>
                <td class="num">{{ $h->total_impressions !== null ? number_format($h->total_impressions) : '—' }}</td>
                <td class="num">{{ $h->bw_impressions !== null ? number_format($h->bw_impressions) : '—' }}</td>
                @if ($printer->is_color)
                    <td class="num">{{ $h->color_impressions !== null ? number_format($h->color_impressions) : '—' }}</td>
                    <td class="num">{{ $h->colorLargeImpressions() !== null ? number_format($h->colorLargeImpressions()) : '—' }}</td>
                @endif
                <td class="num">
                    @if ($h->lowestToner() !== null)
                        <span class="dx-chip {{ $h->lowestToner() <= $lowPct ? 'is-bad' : 'is-ok' }}">{{ $h->lowestToner() }}%</span>
                    @else
                        <span class="muted">—</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="{{ $printer->is_color ? 6 : 4 }}" class="muted">Belum ada riwayat pembacaan.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</section>
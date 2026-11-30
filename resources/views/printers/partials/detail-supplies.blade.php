@php
    $supplyRows = collect($reading?->supplies ?? []);
    $supplySections = [
        'Toner Cartridge(s)' => ['kind' => 'toner', 'title' => 'Kartrid toner'],
        'Waste Toner Container' => ['kind' => 'waste', 'title' => 'Wadah toner bekas'],
        'Drum Cartridge(s)' => ['kind' => 'drum', 'title' => 'Drum'],
        'Transfer Belt Cleaner' => ['kind' => 'transfer_belt_cleaner', 'title' => 'Pembersih transfer belt'],
        'Second Bias Transfer Roll' => ['kind' => 'second_bias_transfer_roll', 'title' => 'Second bias transfer roll'],
        'Transfer Belt' => ['kind' => 'transfer_belt', 'title' => 'Transfer belt'],
    ];
    $itemsForSection = function ($category, $legacyKind) use ($supplyRows) {
        return $supplyRows->filter(function ($supply) use ($category, $legacyKind) {
            if (! empty($supply['category'])) {
                return $supply['category'] === $category;
            }
            $name = strtolower($supply['name'] ?? '');
            if (in_array($legacyKind, ['toner', 'waste', 'drum'], true)) {
                return ($supply['kind'] ?? '') === $legacyKind;
            }
            return ($supply['kind'] ?? '') === 'other' && match ($category) {
                'Transfer Belt Cleaner' => str_contains($name, 'transfer belt cleaner'),
                'Second Bias Transfer Roll' => str_contains($name, 'second bias transfer roll'),
                'Transfer Belt' => str_contains($name, 'transfer belt') && ! str_contains($name, 'cleaner'),
                default => false,
            };
        });
    };
    $stateChip = fn (?string $state) => $state === null || $state === '' ? null : (strcasecmp($state, 'OK') === 0 ? 'is-ok' : (strcasecmp($state, 'Reorder') === 0 ? 'is-warn' : 'is-muted'));
@endphp

{{-- ===== Suplai ===== --}}
<div class="pd-supply-grid">
@foreach ($supplySections as $category => $section)
    @php
        $sectionItems = $itemsForSection($category, $section['kind']);
        $isToner = $category === 'Toner Cartridge(s)';
    @endphp
    <section class="dx-panel pd-supply {{ $isToner ? 'is-toner' : '' }}" aria-label="{{ $section['title'] }}">
        <div class="dx-panel-head">
            <div><h2>{{ $section['title'] }}</h2></div>
            @if ($sectionItems->isNotEmpty())
                <span class="pl-chip">{{ $sectionItems->count() }} komponen</span>
            @endif
        </div>
        @forelse ($sectionItems as $s)
            @php
                $pct = $s['pct'] ?? null;
                $sState = $s['state'] ?? $s['text'] ?? null;
                $chip = $stateChip($sState);
                $pctClamped = $pct !== null ? max(0, min(100, (int) $pct)) : null;
                $ink = $isToner ? ($inkColor($s['name'] ?? null) ?? ($pctClamped !== null ? $levelColor($pctClamped) : 'var(--muted)')) : null;
            @endphp
            <div class="pd-item {{ $isToner ? 'is-ink' : '' }}">
                <div class="pd-item-top">
                    <span class="pd-item-name">
                        @if ($isToner)
                            <i style="background:{{ $ink }}"></i>
                        @endif
                        {{ $s['name'] ?? '-' }}
                    </span>
                    @if ($chip)
                        <span class="dx-chip {{ $chip }}">{{ $sState }}</span>
                    @else
                        <span class="muted pd-na">Belum tersedia</span>
                    @endif
                </div>
                @if ($isToner)
                    @if ($pctClamped !== null)
                        <div class="pd-level" role="progressbar" aria-label="{{ $s['name'] ?? 'Toner' }} tersisa" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pctClamped }}">
                            <span class="pd-level-bar"><span style="width:{{ $pctClamped }}%;background:{{ $ink }}"></span></span>
                            <strong style="color:{{ $pctClamped <= $lowPct ? 'var(--bad)' : 'var(--text)' }}">{{ $pctClamped }}%</strong>
                        </div>
                    @else
                        <span class="muted pd-na">Sisa toner tidak tersedia</span>
                    @endif
                @endif
            </div>
        @empty
            <p class="pd-supply-empty">{{ $reading ? 'Data komponen belum tersedia.' : 'Belum ada pembacaan printer.' }}</p>
        @endforelse
    </section>
@endforeach
</div>
<section class="pd-facts" aria-label="Informasi printer">
    <div class="pd-fact"><span><x-icon name="site" :size="14" />Site</span><strong>{{ $printer->site->name }}</strong></div>
    <div class="pd-fact"><span><x-icon name="plug" :size="14" />Alamat IP</span><strong>{{ $printer->ip_address ?: '-' }}</strong></div>
    <div class="pd-fact"><span><x-icon name="activity" :size="14" />Status dilaporkan</span><strong>{{ $printer->status ?: '-' }}</strong><small>dicek {{ $printer->status_checked_at?->format('d M Y H:i') ?? '-' }}</small></div>
    <div class="pd-fact">
        <span><x-icon name="clock" :size="14" />Terakhir online</span>
        <strong>{{ $printer->last_online_at?->format('d M Y H:i') ?? 'Belum pernah' }}</strong>
        @if ($printer->last_online_at)
            <small>{{ $printer->last_online_at->diffForHumans() }}</small>
        @endif
    </div>
    <div class="pd-fact">
        <span><x-icon name="trend" :size="14" />Agent terakhir lapor</span>
        <strong>{{ $printer->site->last_seen_at?->diffForHumans() ?? '-' }}</strong>
        @if ($printer->site->agent_version)
            <small>v{{ $printer->site->agent_version }}, {{ $printer->site->agent_hostname }}</small>
        @endif
    </div>
</section>
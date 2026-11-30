<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentEnrollment extends Model
{
    protected $fillable = [
        'device_id', 'poll_secret_hash', 'hostname', 'agent_version', 'source_ip',
        'last_seen_at', 'site_id', 'result_token', 'approved_at', 'rejected_at',
    ];

    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
        ];
    }

    /** Nama token Sanctum milik agent ini; dipakai untuk mengenali agent pengirim laporan. */
    public function tokenName(): string
    {
        return 'LocalPH '.$this->device_id;
    }

    public function displayName(): string
    {
        return trim((string) $this->hostname) ?: 'LocalPH '.substr($this->device_id, 0, 8);
    }

    public function isOnline(): bool
    {
        return (bool) $this->last_seen_at?->gte(now()->subMinutes(config('printerhub.stale_after_minutes')));
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
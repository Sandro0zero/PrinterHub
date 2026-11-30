<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravel\Sanctum\HasApiTokens;

/** Satu site mewakili satu lokasi yang dilayani LocalPH. */
class Site extends Model
{
    use HasApiTokens;

    protected $fillable = ['name', 'agent_id', 'agent_version', 'agent_hostname', 'last_seen_at'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    /** Agent LocalPH yang sudah disetujui ke site ini. */
    public function agents(): HasMany
    {
        return $this->hasMany(AgentEnrollment::class)->whereNotNull('approved_at')->orderBy('hostname');
    }

    /** Samakan ringkasan agent di site dengan agent yang paling akhir aktif. */
    public function syncAgentSummary(): void
    {
        $latest = $this->agents()->reorder()->orderByDesc('last_seen_at')->first();

        $this->forceFill([
            'agent_hostname' => $latest?->hostname,
            'agent_version' => $latest?->agent_version,
            'last_seen_at' => $latest?->last_seen_at,
        ])->save();
    }

    public function printers(): HasMany
    {
        return $this->hasMany(Printer::class);
    }
}
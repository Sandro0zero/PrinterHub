<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Printer extends Model
{
    protected $fillable = [
        'site_id', 'serial_number', 'short_serial', 'ip_address', 'model', 'is_color',
        'status', 'status_checked_at', 'last_online_at', 'last_error',
    ];

    protected function casts(): array
    {
        return [
            'is_color' => 'boolean',
            'status_checked_at' => 'datetime',
            'last_online_at' => 'datetime',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function readings(): HasMany
    {
        return $this->hasMany(MeterReading::class);
    }

    public function latestReading(): HasOne
    {
        return $this->hasOne(MeterReading::class)->latestOfMany('read_at');
    }

    /**
     * Online hanya bila agent melaporkan "online" DAN laporannya belum basi.
     * Bila agent mati/internet putus, printer otomatis tampil offline setelah stale_after_minutes.
     */
    protected function isOnline(): Attribute
    {
        return Attribute::get(function () {
            if ($this->status !== 'online' || ! $this->status_checked_at) {
                return false;
            }

            return $this->status_checked_at->gte(now()->subMinutes(config('printerhub.stale_after_minutes')));
        });
    }

    /** 'online' | 'offline' */
    protected function effectiveStatus(): Attribute
    {
        return Attribute::get(fn () => $this->is_online ? 'online' : 'offline');
    }

    /** True bila agent masih melapor "online" tapi datanya sudah basi (agent/internet bermasalah). */
    protected function isStale(): Attribute
    {
        return Attribute::get(fn () => $this->status === 'online' && ! $this->is_online);
    }
}

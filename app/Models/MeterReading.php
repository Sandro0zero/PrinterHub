<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeterReading extends Model
{
    protected $fillable = [
        'printer_id', 'read_at', 'total_impressions', 'bw_impressions', 'color_impressions', 'supplies', 'raw',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'supplies' => 'array',
            'raw' => 'array',
        ];
    }

    public function printer(): BelongsTo
    {
        return $this->belongsTo(Printer::class);
    }

    /** Persentase toner terendah di antara semua warna, null bila tidak ada data. */
    public function lowestToner(): ?int
    {
        $min = collect($this->supplies ?? [])
            ->where('kind', 'toner')
            ->pluck('pct')
            ->filter(fn ($v) => $v !== null)
            ->min();

        return $min === null ? null : (int) $min;
    }

    /** Large impressions are retained in the original billing/counter payload. */
    public function largeImpressions(): ?int
    {
        $rows = $this->raw['billing'] ?? $this->raw['counters'] ?? [];
        $values = collect($rows)
            ->filter(fn ($row) => is_array($row) && isset($row['label']))
            ->mapWithKeys(fn ($row) => [mb_strtolower(trim((string) $row['label'])) => (int) ($row['value'] ?? 0)]);

        foreach (['large impressions', 'total large impressions'] as $label) {
            if ($values->has($label)) {
                return max(0, (int) $values->get($label));
            }
        }

        $parts = $values->filter(fn ($value, $label) => str_contains($label, 'large impressions'));

        return $parts->isEmpty() ? null : max(0, (int) $parts->sum());
    }

    /** Color Large is a subtype/detail of the color meter and must not be added to it again. */
    public function colorLargeImpressions(): ?int
    {
        $rows = $this->raw['billing'] ?? $this->raw['counters'] ?? [];
        $values = collect($rows)
            ->filter(fn ($row) => is_array($row) && isset($row['label']))
            ->mapWithKeys(fn ($row) => [mb_strtolower(trim((string) $row['label'])) => (int) ($row['value'] ?? 0)]);

        foreach (['color large impressions', 'color large'] as $label) {
            if ($values->has($label)) {
                return max(0, (int) $values->get($label));
            }
        }

        return null;
    }
}

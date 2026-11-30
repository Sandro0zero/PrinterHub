<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Printer */
class PrinterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $reading = $this->latestReading;

        return [
            'id' => $this->id,
            'serial_number' => $this->serial_number,
            'ip_address' => $this->ip_address,
            'model' => $this->model,
            'is_color' => $this->is_color,
            'status' => $this->effective_status,        // sudah memperhitungkan data basi
            'reported_status' => $this->status,         // apa adanya dari agent
            'is_stale' => $this->is_stale,
            'status_checked_at' => $this->status_checked_at?->toIso8601String(),
            'last_online_at' => $this->last_online_at?->toIso8601String(),
            'last_error' => $this->last_error,
            'site' => $this->whenLoaded('site', fn () => ['id' => $this->site->id, 'name' => $this->site->name]),
            'latest_reading' => $reading ? [
                'read_at' => $reading->read_at->toIso8601String(),
                'total_impressions' => $reading->total_impressions,
                'bw_impressions' => $reading->bw_impressions,
                'color_impressions' => $reading->color_impressions,
                'large_impressions' => $reading->largeImpressions(),
                'supplies' => $reading->supplies,
            ] : null,
        ];
    }
}

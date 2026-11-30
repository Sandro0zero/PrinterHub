<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi payload agent (lihat "Kontrak API" di README agent). Gagal -> 422 (agent: tolak permanen). */
class StoreReadingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // autentikasi sudah ditangani auth:sanctum
    }

    public function rules(): array
    {
        return [
            'schema_version' => ['required', 'integer', 'in:1'],
            'payload_id' => ['required', 'string', 'max:64'],
            'collected_at' => ['required', 'date'],

            'agent' => ['nullable', 'array'],
            'agent.id' => ['nullable', 'string', 'max:100'],
            'agent.site_name' => ['nullable', 'string', 'max:255'],
            'agent.version' => ['nullable', 'string', 'max:32'],
            'agent.hostname' => ['nullable', 'string', 'max:255'],

            'printers' => ['present', 'array', 'max:500'], // boleh kosong (heartbeat)
            'printers.*.serial' => ['required', 'string', 'max:64'],
            'printers.*.short_serial' => ['nullable', 'string', 'max:32'],
            'printers.*.ip' => ['nullable', 'ip'],
            'printers.*.model' => ['nullable', 'string', 'max:255'],
            'printers.*.is_color' => ['nullable', 'boolean'],
            'printers.*.status' => ['required', 'in:online,offline'],
            'printers.*.polled_at' => ['required', 'date'],
            'printers.*.poll_ms' => ['nullable', 'integer', 'min:0'],
            'printers.*.last_seen_at' => ['nullable', 'date'],
            'printers.*.error' => ['nullable', 'string', 'max:500'],
            'printers.*.supplies_source' => ['nullable', 'string', 'max:16'],

            'printers.*.billing' => ['nullable', 'array'],
            'printers.*.billing.*.label' => ['required', 'string', 'max:255'],
            'printers.*.billing.*.value' => ['required', 'integer', 'min:0'],
            'printers.*.billing.*.oid' => ['nullable', 'string', 'max:255'],

            'printers.*.counters' => ['nullable', 'array'],
            'printers.*.counters.*.label' => ['required', 'string', 'max:255'],
            'printers.*.counters.*.value' => ['required', 'integer', 'min:0'],
            'printers.*.counters.*.oid' => ['nullable', 'string', 'max:255'],

            'printers.*.supplies' => ['nullable', 'array'],
            'printers.*.supplies.*.name' => ['required', 'string', 'max:255'],
            'printers.*.supplies.*.kind' => ['required', 'in:toner,drum,waste,other'],
            'printers.*.supplies.*.category' => ['nullable', 'string', 'max:64'],
            'printers.*.supplies.*.color' => ['nullable', 'string', 'max:16'],
            'printers.*.supplies.*.pct' => ['nullable', 'integer', 'between:0,100'],
            'printers.*.supplies.*.state' => ['nullable', 'string', 'max:255'],
            'printers.*.supplies.*.text' => ['nullable', 'string', 'max:255'],
            'printers.*.supplies.*.detail' => ['nullable', 'string', 'max:255'],
        ];
    }
}

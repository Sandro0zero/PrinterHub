<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreReadingsRequest;
use App\Models\AgentEnrollment;
use App\Models\Site;
use App\Services\ReadingIngestService;
use Illuminate\Http\JsonResponse;

class ReadingController extends Controller
{
    /** POST /api/v1/readings */
    public function store(StoreReadingsRequest $request, ReadingIngestService $ingest): JsonResponse
    {
        $site = $request->user(); // Site pemilik token Sanctum

        $stats = $ingest->ingest($site, $request->validated());
        $this->touchAgent($site, $request->validated('agent') ?? []);

        if ($stats === null) {
            // Agent menganggap 409 sebagai "sudah diterima" dan menghapusnya dari antrean.
            return response()->json([
                'message' => 'Payload sudah pernah diterima.',
                'site' => ['id' => $site->id, 'name' => $site->name, 'agent_id' => $site->agent_id],
            ], 409);
        }

        return response()->json([
            'message' => 'Diterima.',
            'site' => ['id' => $site->id, 'name' => $site->name, 'agent_id' => $site->agent_id],
        ] + $stats, 201);
    }

    /** Catat waktu aktif per agent, dikenali dari nama token yang dipakai. */
    private function touchAgent(Site $site, array $agent): void
    {
        $tokenName = (string) ($site->currentAccessToken()->name ?? '');
        if (! str_starts_with($tokenName, 'LocalPH ')) {
            return; // token manual, tidak terkait agent
        }

        AgentEnrollment::query()
            ->where('site_id', $site->id)
            ->where('device_id', substr($tokenName, strlen('LocalPH ')))
            ->first()
            ?->forceFill(array_filter([
                'last_seen_at' => now(),
                'hostname' => $agent['hostname'] ?? null,
                'agent_version' => $agent['version'] ?? null,
            ]))->save();
    }
}
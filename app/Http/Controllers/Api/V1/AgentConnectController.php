<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AgentEnrollment;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class AgentConnectController extends Controller
{
    public function connect(Request $request): JsonResponse
    {
        $data = $request->validate([
            'device_id' => ['required', 'string', 'regex:/^[a-f0-9]{32,128}$/'],
            'poll_secret' => ['required', 'string', 'min:40', 'max:128'],
            'hostname' => ['nullable', 'string', 'max:255'],
            'agent_version' => ['nullable', 'string', 'max:32'],
        ]);

        $secretHash = hash('sha256', $data['poll_secret']);
        $enrollment = AgentEnrollment::query()->where('device_id', $data['device_id'])->first();

        if ($enrollment && ! hash_equals($enrollment->poll_secret_hash, $secretHash)) {
            return response()->json(['message' => 'Identitas LocalPH tidak cocok.'], 403)
                ->header('Cache-Control', 'no-store, private');
        }

        if (! $enrollment) {
            try {
                $enrollment = AgentEnrollment::create([
                    'device_id' => $data['device_id'],
                    'poll_secret_hash' => $secretHash,
                    'hostname' => $data['hostname'] ?? null,
                    'agent_version' => $data['agent_version'] ?? null,
                    'source_ip' => $request->ip(),
                    'last_seen_at' => now(),
                ]);
            } catch (QueryException $error) {
                // Another request from this installation may have registered first.
                $enrollment = AgentEnrollment::query()->where('device_id', $data['device_id'])->first();
                if (! $enrollment) {
                    throw $error;
                }
                if (! hash_equals($enrollment->poll_secret_hash, $secretHash)) {
                    return response()->json(['message' => 'Identitas LocalPH tidak cocok.'], 403)
                        ->header('Cache-Control', 'no-store, private');
                }
            }
        }

        if ($enrollment->rejected_at) {
            return response()->json([
                'status' => 'rejected',
                'message' => 'Permintaan LocalPH ditolak admin.',
            ], 403)->header('Cache-Control', 'no-store, private');
        }

        $enrollment->forceFill([
            'hostname' => $data['hostname'] ?? $enrollment->hostname,
            'agent_version' => $data['agent_version'] ?? $enrollment->agent_version,
            'source_ip' => $request->ip(),
            'last_seen_at' => now(),
        ])->save();

        if ($enrollment->approved_at) {
            $site = $enrollment->site;
            if (! $site || ! $enrollment->result_token) {
                return response()->json(['message' => 'Koneksi LocalPH ini sudah tidak berlaku.'], 410)
                    ->header('Cache-Control', 'no-store, private');
            }

            // LocalPH memanggil endpoint ini lagi setelah admin menyetujui agent.
            // Catat heartbeat dan metadata saat koneksi aktif, sebelum scan pertama
            // selesai dan mengirim laporan printer.
            $site->forceFill([
                'last_seen_at' => now(),
                'agent_hostname' => $enrollment->hostname ?: $site->agent_hostname,
                'agent_version' => $enrollment->agent_version ?: $site->agent_version,
            ])->save();

            return response()->json([
                'status' => 'connected',
                'token' => Crypt::decryptString($enrollment->result_token),
                'site' => ['id' => $site->id, 'name' => $site->name, 'agent_id' => $site->agent_id],
            ])->header('Cache-Control', 'no-store, private');
        }

        return response()->json([
            'status' => 'pending',
            'message' => 'LocalPH terdaftar dan menunggu persetujuan admin.',
        ], 202)->header('Cache-Control', 'no-store, private');
    }
}

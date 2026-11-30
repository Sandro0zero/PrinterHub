<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AgentEnrollment;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Laravel\Sanctum\PersonalAccessToken;

class AgentController extends Controller
{
    public function index(): View
    {
        return view('admin.agents', [
            'pendingAgents' => AgentEnrollment::query()->whereNull('approved_at')->whereNull('rejected_at')
                ->orderByDesc('last_seen_at')->get(),
            'agents' => AgentEnrollment::query()->with('site')->whereNotNull('approved_at')->whereNotNull('site_id')
                ->orderBy('hostname')->get(),
            'sites' => Site::orderBy('name')->get(),
        ]);
    }

    public function approve(Request $request, AgentEnrollment $agentEnrollment): RedirectResponse
    {
        // "new" = buat site baru, selain itu ID site yang sudah ada.
        $data = $request->validate([
            'site_id' => ['required', Rule::when($request->input('site_id') !== 'new', ['integer', 'exists:sites,id'])],
            'new_site_name' => ['nullable', 'string', 'max:255'],
        ], [
            'site_id.required' => 'Pilih site tujuan terlebih dahulu.',
            'site_id.integer' => 'Site tujuan tidak valid.',
            'site_id.exists' => 'Site tujuan tidak ditemukan.',
        ]);

        $message = DB::transaction(function () use ($agentEnrollment, $data) {
            $enrollment = AgentEnrollment::query()->whereKey($agentEnrollment->id)->lockForUpdate()->firstOrFail();

            if ($enrollment->approved_at) {
                return 'Agent tersebut sudah disetujui.';
            }
            if ($enrollment->rejected_at) {
                return 'Agent tersebut sudah ditolak.';
            }

            $site = $data['site_id'] === 'new'
                ? $this->createSiteFor($enrollment, trim((string) ($data['new_site_name'] ?? '')))
                : Site::query()->whereKey($data['site_id'])->lockForUpdate()->firstOrFail();

            $token = $site->createToken($enrollment->tokenName())->plainTextToken;

            $enrollment->forceFill([
                'site_id' => $site->id,
                'result_token' => Crypt::encryptString($token),
                'approved_at' => now(),
            ])->save();

            return "Agent {$enrollment->displayName()} disetujui ke site {$site->name}.";
        });

        return redirect()->route('admin.agents.index')->with('status', $message);
    }

    public function reject(AgentEnrollment $agentEnrollment): RedirectResponse
    {
        $message = DB::transaction(function () use ($agentEnrollment) {
            $enrollment = AgentEnrollment::query()->whereKey($agentEnrollment->id)->lockForUpdate()->firstOrFail();
            if ($enrollment->approved_at || $enrollment->site_id) {
                return 'Agent yang sudah disetujui tidak dapat ditolak dari daftar ini.';
            }
            if (! $enrollment->rejected_at) {
                $enrollment->forceFill(['rejected_at' => now()])->save();
            }

            return 'Permintaan koneksi agent ditolak.';
        });

        return redirect()->route('admin.agents.index')->with('status', $message);
    }

    public function move(Request $request, AgentEnrollment $agentEnrollment): RedirectResponse
    {
        $data = $request->validate([
            'site_id' => ['required', 'integer', 'exists:sites,id'],
        ], [
            'site_id.required' => 'Pilih site tujuan terlebih dahulu.',
            'site_id.exists' => 'Site tujuan tidak ditemukan.',
        ]);

        $message = DB::transaction(function () use ($agentEnrollment, $data) {
            $enrollment = AgentEnrollment::query()->whereKey($agentEnrollment->id)->lockForUpdate()->firstOrFail();
            if (! $enrollment->approved_at || ! $enrollment->site_id) {
                return 'Hanya agent yang sudah disetujui yang dapat dipindahkan.';
            }

            $target = Site::query()->whereKey($data['site_id'])->lockForUpdate()->firstOrFail();
            if ($target->id === (int) $enrollment->site_id) {
                return "Agent {$enrollment->displayName()} sudah berada di site {$target->name}.";
            }
            $source = $enrollment->site;

            // Isi token tidak berubah; hanya pemiliknya dialihkan, jadi agent tidak perlu pairing ulang.
            $moved = PersonalAccessToken::query()
                ->where('tokenable_type', $target->getMorphClass())
                ->where('tokenable_id', $source->id)
                ->where('name', $enrollment->tokenName())
                ->update(['tokenable_id' => $target->id]);

            if ($moved === 0) {
                return 'Agent tidak dapat dipindahkan karena token koneksinya tidak ditemukan.';
            }

            $enrollment->forceFill(['site_id' => $target->id])->save();
            $source->syncAgentSummary();
            $target->syncAgentSummary();

            return "Agent {$enrollment->displayName()} dipindahkan dari {$source->name} ke {$target->name}. Printer menyusul pada laporan berikutnya.";
        });

        return redirect()->route('admin.agents.index')->with('status', $message);
    }

    public function destroy(AgentEnrollment $agentEnrollment): RedirectResponse
    {
        $message = DB::transaction(function () use ($agentEnrollment) {
            $enrollment = AgentEnrollment::query()->whereKey($agentEnrollment->id)->lockForUpdate()->firstOrFail();
            $site = $enrollment->site_id
                ? Site::query()->whereKey($enrollment->site_id)->lockForUpdate()->first()
                : null;

            if ($site) {
                PersonalAccessToken::query()
                    ->where('tokenable_type', $site->getMorphClass())
                    ->where('tokenable_id', $site->id)
                    ->where('name', $enrollment->tokenName())
                    ->delete();
            }

            // Keep a rejected tombstone so the same LocalPH identity cannot
            // silently register again after its credentials are revoked.
            $enrollment->forceFill([
                'site_id' => null,
                'result_token' => null,
                'rejected_at' => now(),
            ])->save();

            if ($site) {
                $site->syncAgentSummary();
            }

            return "Agent {$enrollment->displayName()} dihapus dari daftar dan akses API-nya dicabut. Site serta data printer tetap disimpan.";
        });

        return redirect()->route('admin.agents.index')->with('status', $message);
    }

    private function createSiteFor(AgentEnrollment $enrollment, string $name): Site
    {
        $agentId = 'localph-'.substr($enrollment->device_id, 0, 32);

        return Site::create([
            'name' => $name !== '' ? $name : $enrollment->displayName(),
            // agent_id unik; kosongkan bila sudah dipakai site lain.
            'agent_id' => Site::where('agent_id', $agentId)->exists() ? null : $agentId,
            'agent_hostname' => $enrollment->hostname ?: null,
            'agent_version' => $enrollment->agent_version,
        ]);
    }
}

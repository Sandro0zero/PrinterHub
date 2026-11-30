<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AgentEnrollment;
use App\Models\Site;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.users.index');
    }

    public function users(): View
    {
        return view('admin.users', ['users' => User::orderBy('name')->get()]);
    }

    public function createUser(): View
    {
        return view('admin.users-create');
    }

    public function editUser(User $user): View
    {
        return view('admin.users-edit', ['user' => $user]);
    }

    public function sites(): View
    {
        return view('admin.sites', [
            'sites' => Site::withCount('printers')->with('agents')->orderBy('name')->get(),
            'pendingCount' => AgentEnrollment::query()->whereNull('approved_at')->whereNull('rejected_at')->count(),
        ]);
    }

    public function editSite(Site $site): View
    {
        return view('admin.sites-edit', ['site' => $site->loadCount('printers')->load('agents')]);
    }

    public function createSite(): View
    {
        return view('admin.sites-create');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'in:'.implode(',', User::ROLES)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::create($data);

        return redirect()->route('admin.users.index')->with('status', "User {$data['email']} berhasil dibuat.");
    }

    public function storeSite(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'agent_id' => ['nullable', 'string', 'max:255', 'unique:sites,agent_id'],
        ]);

        $site = Site::create($data);

        return redirect()->route('admin.sites.index')
            ->with('status', "Site {$site->name} berhasil dibuat.");
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', 'in:'.implode(',', User::ROLES)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.users.edit', $user)
                ->withErrors($validator)->withInput($request->except('password', 'password_confirmation'));
        }

        $data = $validator->validated();

        if ($user->role === User::ROLE_ADMIN && $data['role'] !== User::ROLE_ADMIN) {
            $message = $user->id === $request->user()->id
                ? 'Peran akun admin yang sedang digunakan tidak dapat diturunkan.'
                : 'Peran admin terakhir tidak dapat diubah.';

            if ($user->id === $request->user()->id || User::where('role', User::ROLE_ADMIN)->count() <= 1) {
                return redirect()->route('admin.users.edit', $user)
                    ->withErrors(['role' => $message])->withInput($request->except('password', 'password_confirmation'));
            }
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')->with('status', "User {$user->email} berhasil diperbarui.");
    }

    public function destroySite(Site $site): RedirectResponse
    {
        $siteName = $site->name;

        DB::transaction(function () use ($site) {
            $lockedSite = Site::query()->whereKey($site->id)->lockForUpdate()->firstOrFail();

            // Revoke the agent credentials and enrollment before deleting the site.
            $lockedSite->tokens()->delete();
            AgentEnrollment::query()->where('site_id', $lockedSite->id)->delete();
            DB::table('agent_pairings')->where('site_id', $lockedSite->id)->delete();

            // Foreign-key cascades remove the site's printers, meter readings, and ingested payload history.
            $lockedSite->delete();
        });

        return redirect()->route('admin.sites.index')
            ->with('status', "Site {$siteName} beserta printer, riwayat, dan koneksi agent berhasil dihapus.");
    }

    public function updateSite(Request $request, Site $site): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'agent_id' => ['nullable', 'string', 'max:255', Rule::unique('sites', 'agent_id')->ignore($site->id)],
        ]);

        if ($validator->fails()) {
            return redirect()->route('admin.sites.edit', $site)->withErrors($validator)->withInput();
        }

        $data = $validator->validated();

        $site->update($data);

        return redirect()->route('admin.sites.edit', $site)->with('status', "Site {$site->name} berhasil diperbarui.");
    }

}
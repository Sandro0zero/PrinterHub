<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeknisiDashboardTest extends TestCase
{
    use RefreshDatabase;

    private int $userCount = 0;

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $role.(++$this->userCount).'@example.test',
            'password' => 'secret-password',
            'role' => $role,
        ]);
    }

    public function test_dashboard_shows_the_four_menus_for_teknisi(): void
    {
        $this->actingAs($this->user('teknisi'))->get('/teknisi')
            ->assertOk()
            ->assertSee('Halo, Teknisi')
            ->assertSee(route('teknisi.profile'), false)
            ->assertSee(route('teknisi.sites'), false)
            ->assertSee(route('printers.index'), false)
            ->assertSee(route('teknisi.reports'), false);
    }

    public function test_placeholder_pages_open_for_teknisi(): void
    {
        $teknisi = $this->user('teknisi');

        foreach (['/teknisi/profil' => 'Profil', '/teknisi/sites' => 'Site', '/teknisi/laporan' => 'Laporan'] as $url => $heading) {
            $this->actingAs($teknisi)->get($url)
                ->assertOk()
                ->assertSee('<h1>'.$heading.'</h1>', false)
                ->assertSee('Segera hadir');
        }
    }

    public function test_teknisi_navigation_lists_the_new_menus(): void
    {
        $this->actingAs($this->user('teknisi'))->get('/printers')
            ->assertOk()
            ->assertSee(route('teknisi.dashboard'), false)
            ->assertSee(route('teknisi.sites'), false)
            ->assertSee(route('teknisi.reports'), false)
            ->assertSee(route('teknisi.profile'), false);
    }

    public function test_admin_navigation_does_not_show_teknisi_menus(): void
    {
        $this->actingAs($this->user('admin'))->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('teknisi.reports'), false)
            ->assertDontSee(route('teknisi.profile'), false);
    }

    public function test_admin_cannot_open_teknisi_pages(): void
    {
        $admin = $this->user('admin');

        foreach (['/teknisi', '/teknisi/profil', '/teknisi/sites', '/teknisi/laporan'] as $url) {
            $this->actingAs($admin)->get($url)->assertForbidden();
        }
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/teknisi', '/teknisi/profil', '/teknisi/sites', '/teknisi/laporan'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_home_for_teknisi_still_lands_on_the_attention_list(): void
    {
        $this->actingAs($this->user('teknisi'))->get('/')->assertRedirect('/printers/attention');
    }
}
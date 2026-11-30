<?php

namespace Tests\Feature;

use App\Models\MeterReading;
use App\Models\Printer;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttentionPageTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = Site::create(['name' => 'Kantor Uji']);
    }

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

    private function printer(string $serial, string $model, string $status, $checkedAt, ?int $tonerPct = 80, ?int $siteId = null): Printer
    {
        $printer = Printer::create([
            'site_id' => $siteId ?? $this->site->id,
            'serial_number' => $serial,
            'model' => $model,
            'ip_address' => '192.168.1.'.random_int(2, 250),
            'status' => $status,
            'status_checked_at' => $checkedAt,
            'last_online_at' => $checkedAt,
        ]);

        if ($tonerPct !== null) {
            MeterReading::create([
                'printer_id' => $printer->id,
                'read_at' => $checkedAt,
                'total_impressions' => 1000,
                'supplies' => [['name' => 'Black Toner', 'kind' => 'toner', 'color' => 'Black', 'pct' => $tonerPct]],
                'raw' => [],
            ]);
        }

        return $printer;
    }

    private function seedProblems(): void
    {
        $this->printer('SN-SEHAT', 'Model Sehat', 'online', now()->subMinutes(2), 80);
        $this->printer('SN-OFFLINE', 'Model Offline', 'offline', now()->subMinutes(2), 80);
        $this->printer('SN-TONER', 'Model Toner', 'online', now()->subMinutes(2), 5);
        $this->printer('SN-BASI', 'Model Basi', 'online', now()->subHours(3), 80);
    }

    public function test_admin_and_teknisi_can_open_the_page_but_other_roles_cannot(): void
    {
        $this->actingAs($this->user('admin'))->get('/printers/attention')->assertOk();
        $this->actingAs($this->user('teknisi'))->get('/printers/attention')->assertOk();
        $this->actingAs($this->user('lainnya'))->get('/printers/attention')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/printers/attention')->assertRedirect('/login');
    }

    public function test_only_problem_printers_are_listed_in_priority_order(): void
    {
        $this->seedProblems();

        $response = $this->actingAs($this->user('teknisi'))->get('/printers/attention');

        $response->assertOk()
            ->assertDontSee('SN-SEHAT')
            ->assertSeeInOrder(['SN-OFFLINE', 'SN-TONER', 'SN-BASI']);
    }

    public function test_status_filter_narrows_the_list(): void
    {
        $this->seedProblems();

        $this->actingAs($this->user('teknisi'))->get('/printers/attention?status=low')
            ->assertOk()
            ->assertSee('SN-TONER')
            ->assertDontSee('SN-OFFLINE')
            ->assertDontSee('SN-BASI');

        $this->actingAs($this->user('teknisi'))->get('/printers/attention?status=stale')
            ->assertOk()
            ->assertSee('SN-BASI')
            ->assertDontSee('SN-TONER');
    }

    public function test_site_filter_and_search_work(): void
    {
        $this->seedProblems();
        $other = Site::create(['name' => 'Cabang Lain']);
        $this->printer('SN-CABANG', 'Model Cabang', 'offline', now()->subMinute(), 80, $other->id);

        $this->actingAs($this->user('teknisi'))->get('/printers/attention?site='.$other->id)
            ->assertOk()
            ->assertSee('SN-CABANG')
            ->assertDontSee('SN-OFFLINE');

        $this->actingAs($this->user('teknisi'))->get('/printers/attention?q=cabang')
            ->assertOk()
            ->assertSee('SN-CABANG')
            ->assertDontSee('SN-TONER');
    }

    public function test_teknisi_sees_all_sites(): void
    {
        $other = Site::create(['name' => 'Cabang Lain']);
        $this->printer('SN-A', 'Model A', 'offline', now()->subMinute());
        $this->printer('SN-B', 'Model B', 'offline', now()->subMinute(), 80, $other->id);

        $this->actingAs($this->user('teknisi'))->get('/printers/attention')
            ->assertOk()
            ->assertSee('SN-A')
            ->assertSee('SN-B');
    }

    public function test_shows_healthy_message_when_nothing_needs_attention(): void
    {
        $this->printer('SN-SEHAT', 'Model Sehat', 'online', now()->subMinute(), 80);

        $this->actingAs($this->user('teknisi'))->get('/printers/attention')
            ->assertOk()
            ->assertSee('Semua printer normal')
            ->assertDontSee('SN-SEHAT');
    }

    public function test_invalid_status_filter_is_rejected(): void
    {
        $this->actingAs($this->user('teknisi'))->get('/printers/attention?status=apa-saja')
            ->assertSessionHasErrors('status');
    }

    public function test_home_redirects_by_role(): void
    {
        $this->actingAs($this->user('teknisi'))->get('/')->assertRedirect('/printers/attention');
        $this->actingAs($this->user('admin'))->get('/')->assertRedirect('/dashboard');
    }

    public function test_web_ui_link_uses_only_a_valid_ip(): void
    {
        $printer = $this->printer('SN-OFFLINE', 'Model Offline', 'offline', now()->subMinute());
        $printer->forceFill(['ip_address' => '10.0.0.5'])->save();
        $bad = $this->printer('SN-BAD', 'Model Bad', 'offline', now()->subMinute());
        $bad->forceFill(['ip_address' => 'javascript:alert(1)'])->save();

        $response = $this->actingAs($this->user('teknisi'))->get('/printers/attention');

        $response->assertOk()
            ->assertSee('href="http://10.0.0.5"', false)
            ->assertDontSee('href="http://javascript', false);
    }
}
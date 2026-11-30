<?php

namespace Tests\Feature;

use App\Models\MeterReading;
use App\Models\Printer;
use App\Models\Site;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrinterDetailTeknisiTest extends TestCase
{
    use RefreshDatabase;

    private Printer $printer;
    private int $userCount = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-27 10:00:00'));

        $site = Site::create(['name' => 'Kantor Uji']);
        $this->printer = Printer::create([
            'site_id' => $site->id,
            'serial_number' => 'SN-DETAIL',
            'model' => 'Model Detail',
            'ip_address' => '10.0.0.7',
            'status' => 'online',
            'status_checked_at' => now()->subMinutes(3),
            'last_online_at' => now()->subMinutes(3),
        ]);

        $supplies = [['name' => 'Black Toner', 'kind' => 'toner', 'color' => 'Black', 'pct' => 40]];
        foreach ([
            ['2026-09-30 20:00:00', 400],
            ['2026-10-31 20:00:00', 1000],
            ['2026-11-27 09:00:00', 1500],
        ] as [$at, $total]) {
            MeterReading::create([
                'printer_id' => $this->printer->id,
                'read_at' => $at,
                'total_impressions' => $total,
                'bw_impressions' => $total,
                'supplies' => $supplies,
                'raw' => [],
            ]);
        }
    }

    private function user(string $role): User
    {
        return User::create([
            'name' => ucfirst($role),
            'email' => $role.(++$this->userCount).'@example.test',
            'password' => 'secret-password',
            'role' => $role,
        ]);
    }

    public function test_teknisi_sees_current_and_previous_month_usage(): void
    {
        $response = $this->actingAs($this->user('teknisi'))->get('/printers/'.$this->printer->id);

        $response->assertOk()
            ->assertSee('Bulan ini dan bulan lalu')
            ->assertSee('data-cu="current-total">500<', false)
            ->assertSee('data-cu="previous-total">600<', false);
    }

    public function test_teknisi_sees_quick_actions_and_folded_history_but_no_csv_export(): void
    {
        $response = $this->actingAs($this->user('teknisi'))->get('/printers/'.$this->printer->id);

        $response->assertOk()
            ->assertSee('data-copy="10.0.0.7"', false)
            ->assertSee('href="http://10.0.0.7"', false)
            ->assertSee('<details class="pd-fold">', false)
            ->assertSee('Grafik dan tabel pemakaian')
            ->assertSee('Riwayat pembacaan')
            ->assertDontSee('Ekspor CSV');
    }

    public function test_teknisi_layout_puts_supplies_before_meter_and_usage(): void
    {
        $this->actingAs($this->user('teknisi'))->get('/printers/'.$this->printer->id)
            ->assertOk()
            ->assertSeeInOrder(['Kartrid toner', 'Pembacaan terakhir', 'Bulan ini dan bulan lalu', 'Informasi printer', 'Grafik dan tabel pemakaian']);
    }

    public function test_teknisi_gets_stale_banner_when_agent_stopped_reporting(): void
    {
        $this->printer->forceFill(['status_checked_at' => now()->subHours(3)])->save();

        $this->actingAs($this->user('teknisi'))->get('/printers/'.$this->printer->id)
            ->assertOk()
            ->assertSee('Data basi')
            ->assertSee('mungkin bukan kondisi terkini');
    }

    public function test_healthy_printer_has_no_stale_banner(): void
    {
        $this->actingAs($this->user('teknisi'))->get('/printers/'.$this->printer->id)
            ->assertOk()
            ->assertDontSee('mungkin bukan kondisi terkini');
    }

    public function test_admin_keeps_the_original_layout(): void
    {
        $response = $this->actingAs($this->user('admin'))->get('/printers/'.$this->printer->id);

        $response->assertOk()
            ->assertSee('Ekspor CSV')
            ->assertSee('Hapus printer')
            ->assertDontSee('Bulan ini dan bulan lalu')
            ->assertDontSee('<details class="pd-fold">', false)
            ->assertSeeInOrder(['Informasi printer', 'Pembacaan terakhir', 'Kartrid toner', 'Pemakaian per periode', 'Riwayat pembacaan']);
    }

    public function test_usage_export_route_still_works_for_admin(): void
    {
        $this->actingAs($this->user('admin'))->get('/printers/'.$this->printer->id.'/usage/export')->assertOk();
    }
}

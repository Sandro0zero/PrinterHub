<?php

namespace Tests\Feature;

use App\Models\MeterReading;
use App\Models\Printer;
use App\Models\Site;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrinterBillingSheetTest extends TestCase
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
            'serial_number' => 'SN-BILL/01',
            'model' => 'Model Billing',
            'ip_address' => '10.0.0.9',
            'is_color' => true,
            'status' => 'online',
            'status_checked_at' => now()->subMinutes(3),
            'last_online_at' => now()->subMinutes(3),
        ]);

        foreach ([
            ['2026-10-31 20:00:00', 1000, 700, 300],
            ['2026-11-27 09:00:00', 1500, 1000, 500],
        ] as [$at, $total, $bw, $color]) {
            MeterReading::create([
                'printer_id' => $this->printer->id,
                'read_at' => $at,
                'total_impressions' => $total,
                'bw_impressions' => $bw,
                'color_impressions' => $color,
                'supplies' => [],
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

    private function sheet(string $query = ''): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->user('teknisi'))->get('/printers/'.$this->printer->id.'/billing'.$query);
    }

    public function test_sheet_shows_identity_reading_time_meters_and_current_usage(): void
    {
        $this->sheet()->assertOk()
            ->assertSee('Model Billing')
            ->assertSee('SN-BILL/01')
            ->assertSee('Kantor Uji')
            ->assertSee('27 November 2026, 09:00')
            ->assertSee('data-bs="total">1,500<', false)
            ->assertSee('data-bs="bw">1,000<', false)
            ->assertSee('data-bs="color">500<', false)
            ->assertSee('November 2026')
            ->assertSee('data-bs="usage-total">500<', false)
            ->assertSee('data-bs="usage-bw">300<', false)
            ->assertSee('data-bs="usage-color">200<', false)
            ->assertSee('Online')
            ->assertDontSee('data-bs="stale"', false);
    }

    public function test_sheet_is_standalone_with_print_stylesheet_and_pdf_friendly_title(): void
    {
        $this->sheet()->assertOk()
            ->assertSee('@page { size:A4 portrait', false)
            ->assertSee('<title>billing-SN-BILL_01-20261127</title>', false)
            ->assertDontSee('app-shell');
    }

    public function test_meter_has_color_large_and_no_percentages(): void
    {
        $this->printer->readings()->orderByDesc('read_at')->first()->update([
            'raw' => ['billing' => [['label' => 'Color Large Impressions', 'value' => 11257]]],
        ]);

        $this->sheet()->assertOk()
            ->assertSee('data-bs="color-large">11,257<', false)
            ->assertSee('Cetakan monokrom')
            ->assertSee('Cetakan berwarna')
            ->assertDontSee('67%')
            ->assertDontSee('33%')
            ->assertSee('Seluruh halaman')
            ->assertSee('Cetakan ukuran besar');
    }

    public function test_firmware_suffix_in_model_is_shown_small_instead_of_in_the_title(): void
    {
        $this->printer->forceFill(['model' => 'FUJI XEROX ApeosPort-IV C4470 ;ESS1.104.23,IOT 71.53.0'])->save();

        $this->sheet()->assertOk()
            ->assertSee('<h1>FUJI XEROX ApeosPort-IV C4470</h1>', false)
            ->assertSee('<p class="bs-fw">ESS1.104.23,IOT 71.53.0</p>', false);
    }

    public function test_stale_marker_when_agent_stopped_reporting(): void
    {
        $this->printer->forceFill(['status_checked_at' => now()->subHours(3)])->save();

        $this->sheet()->assertOk()
            ->assertSee('data-bs="stale"', false)
            ->assertSee('Data basi')
            ->assertSee('mungkin bukan kondisi terkini')
            ->assertSee('Offline');
    }

    public function test_stale_marker_when_printer_reports_offline(): void
    {
        $this->printer->forceFill(['status' => 'offline'])->save();

        $this->sheet()->assertOk()
            ->assertSee('data-bs="stale"', false)
            ->assertSee('Printer offline. Angka berasal dari pembacaan');
    }

    public function test_printer_without_readings_shows_empty_state_instead_of_numbers(): void
    {
        $this->printer->readings()->delete();

        $this->sheet()->assertOk()
            ->assertSee('Belum ada data')
            ->assertSee('Belum ada pembacaan meter untuk printer ini.')
            ->assertSee('Belum ada pembacaan pada November 2026.')
            ->assertDontSee('data-bs="total"', false);
    }

    public function test_color_column_is_hidden_for_black_and_white_printers(): void
    {
        $this->printer->forceFill(['is_color' => false])->save();

        $this->sheet()->assertOk()
            ->assertSee('data-bs="bw"', false)
            ->assertDontSee('data-bs="color"', false)
            ->assertDontSee('data-bs="color-large"', false)
            ->assertDontSee('data-bs="usage-color"', false);
    }

    public function test_counter_reset_is_flagged_instead_of_showing_a_bogus_delta(): void
    {
        MeterReading::create([
            'printer_id' => $this->printer->id,
            'read_at' => '2026-11-27 09:30:00',
            'total_impressions' => 20,
            'bw_impressions' => 10,
            'color_impressions' => 10,
            'supplies' => [],
            'raw' => [],
        ]);

        $this->sheet()->assertOk()
            ->assertSee('Meter turun (reset atau ganti board)')
            ->assertDontSee('data-bs="usage-total"', false);
    }

    public function test_aksi_query_is_passed_to_the_page_only_when_valid(): void
    {
        $this->sheet('?aksi=pdf')->assertOk()->assertSee('window.BILLING_AUTO = "pdf"', false);
        $this->sheet('?aksi=png')->assertOk()->assertSee('window.BILLING_AUTO = "png"', false);
        $this->sheet('?aksi=<script>')->assertOk()->assertSee('window.BILLING_AUTO = null', false);
    }

    public function test_admin_and_teknisi_can_open_it(): void
    {
        $url = '/printers/'.$this->printer->id.'/billing';

        $this->actingAs($this->user('admin'))->get($url)->assertOk();
        $this->actingAs($this->user('teknisi'))->get($url)->assertOk();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/printers/'.$this->printer->id.'/billing')->assertRedirect('/login');
    }

    public function test_detail_page_has_export_button_with_pdf_and_png_options_for_both_roles(): void
    {
        foreach (['admin', 'teknisi'] as $role) {
            $this->actingAs($this->user($role))->get('/printers/'.$this->printer->id)
                ->assertOk()
                ->assertSee('Ekspor billing')
                ->assertSee('/printers/'.$this->printer->id.'/billing?aksi=pdf', false)
                ->assertSee('/printers/'.$this->printer->id.'/billing?aksi=png', false);
        }
    }
}
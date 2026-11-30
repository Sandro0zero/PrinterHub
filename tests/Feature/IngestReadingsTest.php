<?php

namespace Tests\Feature;

use App\Models\MeterReading;
use App\Models\Printer;
use App\Models\Site;
use App\Services\UsageCalculator;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngestReadingsTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->site = Site::create(['name' => 'Kantor BM']);
        $this->token = $this->site->createToken('agent')->plainTextToken;
    }

    // ---------------------------------------------------------------- helpers
    private function send(array $printers, ?string $payloadId = null, ?string $token = null)
    {
        $payloadId ??= bin2hex(random_bytes(16));

        return $this->withToken($token ?? $this->token)->postJson('/api/v1/readings', [
            'schema_version' => 1,
            'payload_id' => $payloadId,
            'collected_at' => '2026-11-19T03:20:00Z',
            'agent' => ['id' => 'kantor-bm', 'site_name' => 'Kantor BM', 'version' => '1.0.0', 'hostname' => 'PC-ADMIN'],
            'printers' => $printers,
        ], ['Idempotency-Key' => $payloadId]);
    }

    private function colorPrinter(string $serial = '3XA000001', string $polledAt = '2026-11-19T03:00:00Z'): array
    {
        return [
            'serial' => $serial, 'short_serial' => substr($serial, -6), 'ip' => '192.168.1.10',
            'model' => 'Xerox VersaLink C405', 'is_color' => true, 'status' => 'online',
            'polled_at' => $polledAt, 'poll_ms' => 5200, 'last_seen_at' => $polledAt, 'error' => null,
            'billing' => [
                ['label' => 'Color Impressions', 'value' => 300, 'oid' => '1.3.6.1.1'],
                ['label' => 'Black Impressions', 'value' => 700, 'oid' => '1.3.6.1.2'],
                ['label' => 'Color Large Impressions', 'value' => 10, 'oid' => '1.3.6.1.3'],
                ['label' => 'Total Impressions', 'value' => 1010, 'oid' => '1.3.6.1.4'],
            ],
            'counters' => [],
            'supplies' => [
                ['name' => 'Black Toner', 'kind' => 'toner', 'color' => 'Black', 'pct' => 73, 'state' => 'OK', 'text' => '73% (OK)', 'detail' => ''],
                ['name' => 'Cyan Toner', 'kind' => 'toner', 'color' => 'Cyan', 'pct' => 12, 'state' => 'Low', 'text' => '12% (Low)', 'detail' => ''],
            ],
            'supplies_source' => 'web',
        ];
    }

    private function monoPrinter(string $serial = '3XA000002', string $polledAt = '2026-11-19T03:00:00Z'): array
    {
        return [
            'serial' => $serial, 'ip' => '192.168.1.11', 'model' => 'Xerox B215', 'is_color' => false,
            'status' => 'online', 'polled_at' => $polledAt,
            'billing' => [
                ['label' => 'Total Impressions', 'value' => 5000, 'oid' => 'a'],
                ['label' => 'Copy Service', 'value' => 1000, 'oid' => 'b'],
                ['label' => 'Print Service', 'value' => 4000, 'oid' => 'c'],
            ],
            'supplies' => [['name' => 'Black Toner', 'kind' => 'toner', 'color' => 'Black', 'pct' => 50]],
        ];
    }

    private function offlinePrinter(string $serial, string $polledAt, ?string $lastSeen = null): array
    {
        return [
            'serial' => $serial, 'ip' => '192.168.1.10', 'model' => 'Xerox VersaLink C405', 'is_color' => true,
            'status' => 'offline', 'polled_at' => $polledAt, 'last_seen_at' => $lastSeen,
            'error' => 'SNMP timeout', 'billing' => [], 'counters' => [], 'supplies' => [], 'supplies_source' => null,
        ];
    }

    // ---------------------------------------------------------------- tests
    public function test_batch_of_printers_is_ingested(): void
    {
        $this->send([$this->colorPrinter(), $this->monoPrinter()])
            ->assertCreated()
            ->assertJson(['printers' => 2, 'readings_created' => 2, 'readings_skipped' => 0]);

        $this->assertSame(2, Printer::count());
        $this->assertSame(2, MeterReading::count());

        $color = Printer::where('serial_number', '3XA000001')->first();
        $this->assertSame($this->site->id, $color->site_id);
        $this->assertTrue($color->is_online);

        $r = $color->latestReading;
        $this->assertSame(1010, $r->total_impressions);
        $this->assertSame(700, $r->bw_impressions);
        $this->assertSame(310, $r->color_impressions); // Color + Color Large
        $this->assertSame(12, $r->lowestToner());

        $mono = Printer::where('serial_number', '3XA000002')->first()->latestReading;
        $this->assertSame(5000, $mono->total_impressions);
        $this->assertSame(5000, $mono->bw_impressions);  // monokrom: semua B/W
        $this->assertSame(0, $mono->color_impressions);

        $this->assertNotNull($this->site->fresh()->last_seen_at);
    }

    public function test_same_payload_id_returns_409_and_stores_nothing_twice(): void
    {
        $id = str_repeat('a', 32);

        $this->send([$this->colorPrinter()], $id)->assertCreated();
        $this->send([$this->colorPrinter()], $id)->assertStatus(409);

        $this->assertSame(1, MeterReading::count());
    }

    public function test_same_printer_and_read_at_in_a_new_payload_is_not_duplicated(): void
    {
        $this->send([$this->colorPrinter()])->assertCreated()->assertJson(['readings_created' => 1]);
        $this->send([$this->colorPrinter()])->assertCreated()->assertJson(['readings_created' => 0, 'readings_skipped' => 1]);

        $this->assertSame(1, Printer::count());
        $this->assertSame(1, MeterReading::count());
    }

    public function test_offline_report_updates_status_without_creating_a_reading(): void
    {
        $this->send([$this->colorPrinter('3XA000001', '2026-11-19T03:00:00Z')])->assertCreated();
        $this->send([$this->offlinePrinter('3XA000001', '2026-11-19T03:30:00Z', '2026-11-19T03:00:00Z')])->assertCreated();

        $p = Printer::first();
        $this->assertSame('offline', $p->status);
        $this->assertFalse($p->is_online);
        $this->assertSame('SNMP timeout', $p->last_error);
        $this->assertSame('2026-11-19 03:00:00', $p->last_online_at->utc()->format('Y-m-d H:i:s'));
        $this->assertSame(1, MeterReading::count());
    }

    public function test_older_queued_report_does_not_overwrite_newer_status(): void
    {
        $this->send([$this->colorPrinter('3XA000001', '2026-11-19T04:00:00Z')])->assertCreated();
        $this->send([$this->offlinePrinter('3XA000001', '2026-11-19T03:00:00Z')])->assertCreated();

        $this->assertSame('online', Printer::first()->status);
    }

    public function test_online_report_becomes_offline_when_stale(): void
    {
        Carbon::setTestNow('2026-11-19T03:05:00Z');
        $this->send([$this->colorPrinter('3XA000001', '2026-11-19T03:00:00Z')])->assertCreated();
        $this->assertTrue(Printer::first()->is_online);

        Carbon::setTestNow('2026-11-19T04:00:00Z'); // 60 menit > stale_after_minutes (45)
        $p = Printer::first();
        $this->assertFalse($p->is_online);
        $this->assertTrue($p->is_stale);
        $this->assertSame('offline', $p->effective_status);

        Carbon::setTestNow();
    }

    public function test_empty_printers_list_works_as_heartbeat(): void
    {
        $this->send([])->assertCreated()->assertJson(['printers' => 0]);
        $this->assertNotNull($this->site->fresh()->last_seen_at);
    }

    public function test_invalid_payload_is_rejected_with_422(): void
    {
        $bad = $this->monoPrinter();
        $bad['status'] = 'sleeping';

        $this->send([$bad])->assertStatus(422)->assertJsonValidationErrors(['printers.0.status']);
    }

    public function test_requires_valid_token(): void
    {
        $this->postJson('/api/v1/readings', [])->assertUnauthorized();
        $this->send([], null, 'bukan-token-valid')->assertUnauthorized();
    }

    public function test_site_only_sees_its_own_printers(): void
    {
        $this->send([$this->colorPrinter()])->assertCreated();
        $other = Site::create(['name' => 'Cabang Lain']);
        $otherToken = $other->createToken('agent')->plainTextToken;
        $printer = Printer::first();

        $this->withToken($otherToken)->getJson('/api/v1/printers')->assertOk()->assertJsonCount(0, 'data');
        $this->withToken($otherToken)->getJson("/api/v1/printers/{$printer->id}")->assertNotFound();
        $this->withToken($this->token)->getJson("/api/v1/printers/{$printer->id}")->assertOk()->assertJsonPath('data.status', 'online');
    }

    public function test_usage_is_difference_between_periods_and_flags_anomalies(): void
    {
        $site = $this->site;
        $printer = Printer::create(['site_id' => $site->id, 'serial_number' => 'X1', 'is_color' => true, 'status' => 'online', 'status_checked_at' => now()]);
        $mk = fn (string $at, int $t, int $bw, int $c) => MeterReading::create([
            'printer_id' => $printer->id, 'read_at' => $at,
            'total_impressions' => $t, 'bw_impressions' => $bw, 'color_impressions' => $c,
        ]);

        $mk('2026-11-10 12:00:00', 1000, 800, 200);
        $mk('2026-11-11 12:00:00', 1500, 1200, 300);    // +500 / +400 / +100
        $mk('2026-11-12 12:00:00', 400, 300, 100);      // meter turun -> reset
        $mk('2026-11-13 12:00:00', 400 + 500000, 300 + 400000, 100 + 100000); // lonjakan

        $rows = (new UsageCalculator)->calculate($printer, Carbon::parse('2026-11-10 00:00:00'), Carbon::parse('2026-11-14 00:00:00'), 'day');

        $this->assertCount(4, $rows);
        $this->assertTrue($rows[0]['baseline']);
        $this->assertNull($rows[0]['total']);

        $this->assertSame([500, 400, 100], [$rows[1]['total'], $rows[1]['bw'], $rows[1]['color']]);
        $this->assertNull($rows[1]['anomaly']);

        $this->assertSame('counter_reset', $rows[2]['anomaly']);
        $this->assertNull($rows[2]['total']);

        $this->assertSame('spike', $rows[3]['anomaly']);
    }

    public function test_dashboard_requires_login_and_admin_only_actions(): void
    {
        $this->send([$this->colorPrinter()])->assertCreated();
        $printer = Printer::first();

        $this->get('/printers')->assertRedirect('/login');

        $teknisi = \App\Models\User::factory()->create(['role' => 'teknisi']);
        $this->actingAs($teknisi)->get('/printers')->assertOk()->assertSee('Xerox VersaLink C405');
        $this->actingAs($teknisi)->get("/printers/{$printer->id}")->assertOk()->assertDontSee('Data mentah dari agent');
        $this->actingAs($teknisi)->delete("/printers/{$printer->id}")->assertForbidden();

        $admin = \App\Models\User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get("/printers/{$printer->id}")->assertOk()->assertSee('Data mentah dari agent');
        $this->actingAs($admin)->delete("/printers/{$printer->id}")->assertRedirect('/printers');
        $this->assertSame(0, Printer::count());
    }
}

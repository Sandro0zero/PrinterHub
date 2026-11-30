<?php

namespace Database\Seeders;

use App\Models\MeterReading;
use App\Models\Printer;
use App\Models\Site;
use Illuminate\Database\Seeder;

class PrinterHubDemoSeeder extends Seeder
{
    /** Seed predictable demo data without creating a shared-password user. */
    public function run(): void
    {
        $sites = [
            'demo-jakarta' => Site::updateOrCreate(
                ['agent_id' => 'demo-jakarta'],
                ['name' => 'Kantor Pusat Jakarta', 'agent_version' => 'demo-1.0', 'agent_hostname' => 'AGENT-JKT', 'last_seen_at' => now()],
            ),
            'demo-bandung' => Site::updateOrCreate(
                ['agent_id' => 'demo-bandung'],
                ['name' => 'Cabang Bandung', 'agent_version' => 'demo-1.0', 'agent_hostname' => 'AGENT-BDG', 'last_seen_at' => now()->subMinutes(8)],
            ),
        ];

        $definitions = [
            ['serial' => 'DEMO-XRX-C405-001', 'site' => 'demo-jakarta', 'model' => 'Xerox VersaLink C405', 'ip' => '192.168.10.21', 'color' => true, 'status' => 'online', 'toner' => [68, 72, 12, 55]],
            ['serial' => 'DEMO-XRX-B215-002', 'site' => 'demo-jakarta', 'model' => 'Xerox B215', 'ip' => '192.168.10.22', 'color' => false, 'status' => 'online', 'toner' => [42]],
            ['serial' => 'DEMO-XRX-C405-003', 'site' => 'demo-jakarta', 'model' => 'Xerox VersaLink C405', 'ip' => '192.168.10.23', 'color' => true, 'status' => 'offline', 'toner' => [31, 28, 44, 36]],
            ['serial' => 'DEMO-XRX-ALT-004', 'site' => 'demo-bandung', 'model' => 'Xerox AltaLink C8155', 'ip' => '192.168.20.15', 'color' => true, 'status' => 'stale', 'toner' => [81, 63, 59, 72]],
        ];

        foreach ($definitions as $index => $definition) {
            $checkedAt = match ($definition['status']) {
                'offline' => now()->subMinutes(4),
                'stale' => now()->subMinutes(70),
                default => now()->subMinutes(3),
            };
            $reportedStatus = $definition['status'] === 'offline' ? 'offline' : 'online';

            $printer = Printer::updateOrCreate(
                ['serial_number' => $definition['serial']],
                [
                    'site_id' => $sites[$definition['site']]->id,
                    'short_serial' => substr($definition['serial'], -6),
                    'ip_address' => $definition['ip'],
                    'model' => $definition['model'],
                    'is_color' => $definition['color'],
                    'status' => $reportedStatus,
                    'status_checked_at' => $checkedAt,
                    'last_online_at' => $definition['status'] === 'offline' ? now()->subHours(2) : $checkedAt,
                    'last_error' => $definition['status'] === 'offline' ? 'SNMP timeout (data contoh)' : null,
                ],
            );

            foreach (range(13, 0) as $daysAgo) {
                $readAt = now()->subDays($daysAgo)->setTime(9, 0)->micro(0);
                $total = 18420 + ($index * 8200) + ((13 - $daysAgo) * (175 + ($index * 27)));
                $color = $definition['color'] ? (int) round($total * 0.32) : 0;
                $bw = $total - $color;
                $supplies = $this->supplies($definition['color'], $definition['toner'], 13 - $daysAgo);

                MeterReading::updateOrCreate(
                    ['printer_id' => $printer->id, 'read_at' => $readAt],
                    [
                        'total_impressions' => $total,
                        'bw_impressions' => $bw,
                        'color_impressions' => $color,
                        'supplies' => $supplies,
                        'raw' => [
                            'status' => $reportedStatus,
                            'billing' => [
                                ['label' => 'Total Impressions', 'value' => $total],
                                ['label' => 'Black Impressions', 'value' => $bw],
                                ['label' => 'Color Impressions', 'value' => $color],
                            ],
                            'supplies' => $supplies,
                            'demo' => true,
                        ],
                    ],
                );
            }
        }
    }

    /** @return list<array{name:string,kind:string,color:string,pct:int,state:string}> */
    private function supplies(bool $isColor, array $startingLevels, int $daysElapsed): array
    {
        $colors = $isColor ? ['Black', 'Cyan', 'Magenta', 'Yellow'] : ['Black'];

        return collect($colors)->values()->map(function (string $color, int $index) use ($startingLevels, $daysElapsed) {
            $pct = max(5, $startingLevels[$index] - (int) floor($daysElapsed / 3));

            return [
                'name' => "{$color} Toner",
                'kind' => 'toner',
                'color' => $color,
                'pct' => $pct,
                'state' => $pct <= 15 ? 'Low' : 'OK',
            ];
        })->all();
    }
}

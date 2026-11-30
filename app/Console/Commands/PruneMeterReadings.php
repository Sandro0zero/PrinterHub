<?php

namespace App\Console\Commands;

use App\Models\Printer;
use App\Services\MeterReadingRetention;
use Illuminate\Console\Command;

class PruneMeterReadings extends Command
{
    protected $signature = 'printerhub:prune-readings';

    protected $description = 'Pertahankan satu pembacaan meter terbaru per printer per hari.';

    public function handle(MeterReadingRetention $retention): int
    {
        $deleted = 0;

        Printer::query()->select('id')->chunkById(100, function ($printers) use ($retention, &$deleted) {
            foreach ($printers as $printer) {
                $deleted += $retention->keepOnePerDay($printer);
            }
        });

        $this->info("{$deleted} pembacaan duplikat harian dihapus.");

        return self::SUCCESS;
    }
}

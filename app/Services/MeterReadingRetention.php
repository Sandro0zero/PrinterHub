<?php

namespace App\Services;

use App\Models\Printer;
use Illuminate\Support\Facades\DB;

class MeterReadingRetention
{
    /** Keep the latest reading per local calendar day and return the number removed. */
    public function keepOnePerDay(Printer $printer): int
    {
        return DB::transaction(function () use ($printer) {
            $lockedPrinter = Printer::query()->whereKey($printer->id)->lockForUpdate()->first();
            if (! $lockedPrinter) {
                return 0;
            }

            $keepIds = DB::table('meter_readings as candidate')
                ->where('candidate.printer_id', $lockedPrinter->id)
                ->whereRaw("candidate.read_at = (
                    SELECT MAX(latest.read_at)
                    FROM meter_readings AS latest
                    WHERE latest.printer_id = candidate.printer_id
                      AND DATE(latest.read_at) = DATE(candidate.read_at)
                )")
                ->pluck('candidate.id');

            if ($keepIds->isEmpty()) {
                return 0;
            }

            return DB::table('meter_readings')
                ->where('printer_id', $lockedPrinter->id)
                ->whereNotIn('id', $keepIds)
                ->delete();
        });
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneIngestedPayloads extends Command
{
    protected $signature = 'printerhub:prune-payloads {--days= : Override retention days from printerhub config}';

    protected $description = 'Hapus catatan idempotensi payload yang melewati masa retensi.';

    public function handle(): int
    {
        $days = $this->option('days') ?? config('printerhub.payload_retention_days');

        if (filter_var($days, FILTER_VALIDATE_INT) === false || (int) $days < 1) {
            $this->error('Masa retensi harus berupa bilangan bulat minimal 1 hari.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays((int) $days);
        $deleted = DB::table('ingested_payloads')->where('received_at', '<', $cutoff)->delete();

        $this->info("{$deleted} catatan payload sebelum {$cutoff->toDateTimeString()} dihapus (retensi {$days} hari).");
        $this->comment('Idempotensi payload hanya dijamin selama catatan masih berada dalam masa retensi.');

        return self::SUCCESS;
    }
}

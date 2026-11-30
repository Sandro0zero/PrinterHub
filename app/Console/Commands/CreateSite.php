<?php

namespace App\Console\Commands;

use App\Models\Site;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateSite extends Command
{
    protected $signature = 'site:create {name : Nama site, mis. "Kantor BM"} {--agent-id= : Agent ID opsional}';

    protected $description = 'Buat site baru untuk Printer Hub.';

    public function handle(): int
    {
        $attributes = [
            'name' => trim($this->argument('name')),
            'agent_id' => $this->option('agent-id') ?: null,
        ];
        $validator = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'agent_id' => ['nullable', 'string', 'max:255', 'unique:sites,agent_id'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $site = Site::create($attributes);

        $this->info("Site #{$site->id} \"{$site->name}\" dibuat.");
        $this->line('LocalPH baru akan muncul di halaman Agent dan menunggu persetujuan admin.');

        return self::SUCCESS;
    }
}
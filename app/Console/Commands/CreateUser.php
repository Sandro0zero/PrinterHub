<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateUser extends Command
{
    protected $signature = 'user:create {name} {email} {role : admin atau teknisi} {--password= : kosongkan untuk diminta interaktif}';

    protected $description = 'Buat user dashboard (role admin / teknisi).';

    public function handle(): int
    {
        $password = $this->option('password') ?: $this->secret('Password (min. 8 karakter)');

        $v = Validator::make(
            ['name' => $this->argument('name'), 'email' => $this->argument('email'), 'role' => $this->argument('role'), 'password' => $password],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'unique:users,email'],
                'role' => ['required', 'in:'.implode(',', User::ROLES)],
                'password' => ['required', 'string', 'min:8'],
            ]
        );

        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        User::create($v->validated());
        $this->info("User {$this->argument('email')} ({$this->argument('role')}) dibuat.");

        return self::SUCCESS;
    }
}

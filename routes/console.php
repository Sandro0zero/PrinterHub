<?php

use Illuminate\Support\Facades\Schedule;

// Command artisan dimuat otomatis dari app/Console/Commands.
Schedule::command('printerhub:prune-payloads')->dailyAt('02:15');
Schedule::command('printerhub:prune-readings')->dailyAt('02:20')->withoutOverlapping();

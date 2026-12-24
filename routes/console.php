<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

// Needs one cron line on the server: * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('db:backup')->dailyAt('03:10')->withoutOverlapping();
Schedule::command('cache:prune-expired')->dailyAt('03:30');
Schedule::command('auth:clear-resets')->daily();
// a heartbeat the admin health page reads to tell whether cron is running
Schedule::call(fn () => Cache::forever('scheduler:last-run', now()->timestamp))->everyFiveMinutes()->name('scheduler-heartbeat');

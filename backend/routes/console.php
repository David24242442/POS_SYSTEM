<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Scheduled MySQL (Client) <-> PostgreSQL (Central) Synchronization
|--------------------------------------------------------------------------
| Runs every minute in the background via `php artisan schedule:work` to push
| local branch sales/stock/audit records to central PostgreSQL and pull down
| master catalog & branch updates without blocking counter operations.
*/
Schedule::command('pos:sync --direction=both')
    ->everyMinute()
    ->withoutOverlapping()
    ->when(fn () => (bool) config('pos.sync.enabled', true));

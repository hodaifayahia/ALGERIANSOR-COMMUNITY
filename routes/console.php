<?php

use App\Console\Commands\PurgeDeletedAccountsCommand;
use App\Console\Commands\PurgePartnerApplicationsCommand;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
|
| Run by `php artisan schedule:run` every minute (cron) in production.
|
*/

// Law 18-07: deleted accounts are erased for good once their retention period is over.
Schedule::command(PurgeDeletedAccountsCommand::class)
    ->dailyAt('03:15')
    ->onOneServer()
    ->withoutOverlapping();

// Law 18-07 (ADR-044, D22): retention periods of partner applications (erase, expire, anonymise).
Schedule::command(PurgePartnerApplicationsCommand::class)
    ->dailyAt('03:30')
    ->onOneServer()
    ->withoutOverlapping();

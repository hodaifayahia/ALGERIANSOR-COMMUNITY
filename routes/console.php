<?php

use App\Console\Commands\DispatchAnnouncements;
use App\Console\Commands\PurgeDeletedAccountsCommand;
use App\Console\Commands\PurgePartnerApplicationsCommand;
use App\Console\Commands\PurgePublicDataCommand;
use App\Console\Commands\SendEventReminders;
use App\Jobs\RefreshPublicStats;
use App\Models\ContentReport;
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

// Law 18-07 (Phase 3 contract §8.4): retention of newsletter, contact and conversion data.
Schedule::command(PurgePublicDataCommand::class)
    ->dailyAt('03:30')
    ->onOneServer()
    ->withoutOverlapping();

// Law 18-07 (Phase 4 contract §10, ADR P4-O): resolved community reports are pruned after their retention period.
Schedule::command('model:prune', ['--model' => [ContentReport::class]])
    ->dailyAt('03:45')
    ->onOneServer()
    ->withoutOverlapping();

// Public statistics (contract §6.1): refreshed by the queue, dispatched only from here, never from a request.
Schedule::job(new RefreshPublicStats)
    ->everyFiveMinutes()
    ->onOneServer()
    ->withoutOverlapping();

// Announcements (ADR P56-I): due announcements are sent once, every five minutes.
Schedule::command(DispatchAnnouncements::class)
    ->everyFiveMinutes()
    ->onOneServer()
    ->withoutOverlapping();

// Events (ADR P56-J): reminders of the events starting within asr.events.reminder_hours, once per event.
Schedule::command(SendEventReminders::class)
    ->hourly()
    ->onOneServer()
    ->withoutOverlapping();

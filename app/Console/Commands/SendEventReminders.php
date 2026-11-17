<?php

namespace App\Console\Commands;

use App\Support\Events\RegistrationService;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Reminds registered members of the events starting within `asr.events.reminder_hours` (once per event), scheduled
 * hourly (RegistrationService::sendDueReminders(), run unrestricted).
 */
#[Signature('events:send-reminders')]
#[Description('Remind registered members of the events starting soon (once per event)')]
class SendEventReminders extends Command
{
    public function handle(RegistrationService $registrations): int
    {
        $events = CurrentInstitution::instance()->runUnrestricted(fn (): int => $registrations->sendDueReminders());

        $this->components->info("Events reminded: {$events}.");

        return self::SUCCESS;
    }
}

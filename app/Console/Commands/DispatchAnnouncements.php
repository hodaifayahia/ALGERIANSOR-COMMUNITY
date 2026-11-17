<?php

namespace App\Console\Commands;

use App\Support\Announcements\AnnouncementService;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Sends every due announcement once (ADR P56-I), scheduled every five minutes. Owner: p5-announcements (core stub).
 */
#[Signature('announcements:dispatch')]
#[Description('Send the announcements whose publication date has come (once each)')]
class DispatchAnnouncements extends Command
{
    public function handle(AnnouncementService $announcements): int
    {
        $sent = CurrentInstitution::instance()->runUnrestricted(fn (): int => $announcements->dispatchDue());

        $this->components->info("Announcements sent: {$sent}.");

        return self::SUCCESS;
    }
}

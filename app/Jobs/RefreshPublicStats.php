<?php

namespace App\Jobs;

use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Stats\PublicStats;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Recomputes the public statistics every five minutes (contract §6.1). Dispatched by the scheduler only, never from a
 * request; it computes unrestricted (rule R1) even when hydrated with a restricted institution context.
 */
class RefreshPublicStats implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 240;

    public function handle(PublicStats $stats): void
    {
        CurrentInstitution::instance()->runUnrestricted(fn () => $stats->refresh());
    }
}

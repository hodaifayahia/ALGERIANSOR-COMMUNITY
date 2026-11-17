<?php

namespace App\Observers\Recognition;

use App\Enums\HoursStatus;
use App\Enums\PointSource;
use App\Models\VolunteerHour;
use App\Observers\Recognition\Concerns\RecordsPoints;

/**
 * Points for approved volunteer hours (Phase 8 contract §6, ADR P8-H): approving an hours entry awards
 * `round(hours × per_hour)` points (quantity = hours) once per entry; leaving the approved status reverses them.
 * The ledger subject is the hours entry itself, so several approved entries of one initiative each count.
 */
class VolunteerHourObserver
{
    use RecordsPoints;

    public function updated(VolunteerHour $hour): void
    {
        if (! $hour->wasChanged('status')) {
            return;
        }

        $approved = $hour->status === HoursStatus::Approved;
        $wasApproved = $hour->getOriginal('status') === HoursStatus::Approved;

        if ($approved === $wasApproved) {
            return;
        }

        $userId = (int) $hour->user_id;
        $hourId = (int) $hour->getKey();

        $this->afterCommit(function () use ($userId, $hourId, $approved): void {
            $fresh = VolunteerHour::query()->find($hourId);

            if ($fresh === null) {
                return;
            }

            $approved
                ? $this->awardPoints($userId, PointSource::VolunteerHours, $fresh, (float) $fresh->hours)
                : $this->reversePoints($userId, PointSource::VolunteerHours, $fresh);
        });
    }
}

<?php

namespace App\Observers\Recognition;

use App\Enums\HoursStatus;
use App\Enums\PointSource;
use App\Models\VolunteerHour;
use App\Observers\Recognition\Concerns\RecordsPoints;

/**
 * Points for approved volunteer hours (Phase 8 contract §6, ADR P8-H): approving an hours entry awards
 * `round(hours × per_hour)` points (quantity = hours) once per entry; leaving the approved status reverses them.
 * The ledger subject is the hours entry itself, so several approved entries of one initiative each count. An entry
 * created already approved (e.g. logged by a supervisor) awards on create (Phase 9 contract P9-I).
 */
class VolunteerHourObserver
{
    use RecordsPoints;

    public function created(VolunteerHour $hour): void
    {
        if ($hour->status === HoursStatus::Approved) {
            $this->sync($hour, true);
        }
    }

    public function updated(VolunteerHour $hour): void
    {
        if (! $hour->wasChanged('status')) {
            return;
        }

        $approved = $hour->status === HoursStatus::Approved;
        $wasApproved = $hour->getOriginal('status') === HoursStatus::Approved;

        if ($approved !== $wasApproved) {
            $this->sync($hour, $approved);
        }
    }

    private function sync(VolunteerHour $hour, bool $approved): void
    {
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

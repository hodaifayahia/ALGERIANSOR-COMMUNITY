<?php

namespace App\Observers\Recognition;

use App\Enums\PointSource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Observers\Recognition\Concerns\RecordsPoints;

/**
 * Points for attending an event (Phase 8 contract §6, ADR P8-H): a check-in awards `event_attended` once per member and
 * event; clearing the check-in reverses it. Written after commit; badges evaluated after an award. A registration created
 * already checked in (e.g. walk-in check-in) awards on create (Phase 9 contract P9-I).
 */
class EventRegistrationObserver
{
    use RecordsPoints;

    public function created(EventRegistration $registration): void
    {
        if ($registration->checked_in_at !== null) {
            $this->sync($registration);
        }
    }

    public function updated(EventRegistration $registration): void
    {
        if ($registration->wasChanged('checked_in_at')) {
            $this->sync($registration);
        }
    }

    private function sync(EventRegistration $registration): void
    {
        $userId = (int) $registration->user_id;
        $eventId = (int) $registration->event_id;
        $checkedIn = $registration->checked_in_at !== null;

        $this->afterCommit(function () use ($userId, $eventId, $checkedIn): void {
            $event = Event::withTrashed()->find($eventId);

            if ($event === null) {
                return;
            }

            $checkedIn
                ? $this->awardPoints($userId, PointSource::EventAttended, $event->trashed() ? null : $event)
                : $this->reversePoints($userId, PointSource::EventAttended, $event);
        });
    }
}

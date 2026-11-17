<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use LogicException;

/**
 * The member registered for an event, or joined its waiting list (Phases 5-6 contract §9): sent to the registrant.
 */
#[DeleteWhenMissingModels]
class EventRegistrationConfirmed extends EventNotification
{
    public function __construct(public EventRegistration $registration)
    {
        $this->afterCommit();
    }

    protected function event(): Event
    {
        return $this->registration->event ?? throw new LogicException('A registration belongs to an event.');
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $waitlisted = $this->registration->status === RegistrationStatus::Waitlisted;
        $notification = FilamentNotification::make()->icon($waitlisted ? Heroicon::OutlinedClock : Heroicon::OutlinedTicket);

        return $this->build($notifiable, $waitlisted ? 'waitlisted' : 'registered', $waitlisted ? $notification->warning() : $notification->success());
    }
}

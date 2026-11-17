<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Models\Event;
use App\Models\EventRegistration;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use LogicException;

/**
 * A seat was freed and the member's waitlisted registration now holds it (Phases 5-6 contract §9).
 */
#[DeleteWhenMissingModels]
class WaitlistPromoted extends EventNotification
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
        return $this->build($notifiable, 'promoted', FilamentNotification::make()->icon(Heroicon::OutlinedTicket)->success());
    }
}

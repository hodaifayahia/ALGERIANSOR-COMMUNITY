<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * The event starts within `asr.events.reminder_hours` (Phases 5-6 contract §9): sent once to its registered members
 * (not the waiting list) by `events:send-reminders`; dropped if the event was cancelled meanwhile.
 */
#[DeleteWhenMissingModels]
class EventReminder extends EventNotification
{
    public function __construct(public Event $event)
    {
        $this->afterCommit();
    }

    protected function event(): Event
    {
        return $this->event;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $this->event->status === EventStatus::Published && parent::shouldSend($notifiable, $channel);
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        return $this->build($notifiable, 'reminder', FilamentNotification::make()->icon(Heroicon::OutlinedBellAlert)->info());
    }
}

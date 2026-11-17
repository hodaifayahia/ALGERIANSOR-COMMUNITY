<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Models\Event;
use App\Models\User;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * The event was cancelled (Phases 5-6 contract §9): sent to its active registrants, never to the member who cancelled
 * it (`viewData.actor_uuid`).
 */
#[DeleteWhenMissingModels]
class EventCancelled extends EventNotification
{
    public function __construct(
        public Event $event,
        public User $actor,
    ) {
        $this->afterCommit();
    }

    protected function event(): Event
    {
        return $this->event;
    }

    protected function actor(): ?User
    {
        return $this->actor;
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        return $this->build($notifiable, 'cancelled', FilamentNotification::make()->icon(Heroicon::OutlinedXCircle)->danger());
    }
}

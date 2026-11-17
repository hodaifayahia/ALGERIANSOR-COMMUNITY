<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\Enums\NotificationCategory;
use App\Models\Event;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Campus\CampusUrls;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Gate;

/**
 * Base of the event notifications (Phases 5-6 contract §9): category `events`, queued after commit, in the
 * recipient's language, sent only while the member can still see the event, with a link to the event page of their
 * panel (CampusUrls) and the event's UUID in `viewData.target_uuid`.
 */
abstract class EventNotification extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Events;
    }

    abstract protected function event(): Event;

    /**
     * The member who caused it (never notified), if any.
     */
    protected function actor(): ?User
    {
        return null;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || ($this->actor()?->is($notifiable) ?? false)) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('view', $this->event()),
        );
    }

    /**
     * The Filament notification with the event link and view data.
     */
    protected function build(object $notifiable, string $key, FilamentNotification $notification): FilamentNotification
    {
        $event = $this->event();
        $actor = $this->actor();

        $notification
            ->title(__('events.notifications.'.$key.'.title', ['event' => e($event->title)]))
            ->body(__('events.notifications.'.$key.'.body', [
                'date' => $event->starts_at->locale(app()->getLocale())->translatedFormat((string) __('events.formats.datetime')),
            ]))
            ->viewData(array_filter([
                'target_uuid' => $event->uuid,
                'actor_uuid' => $actor?->uuid,
            ]));

        $url = $notifiable instanceof User ? app(CampusUrls::class)->event($event, $notifiable) : null;

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('events.notifications.open'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }
}

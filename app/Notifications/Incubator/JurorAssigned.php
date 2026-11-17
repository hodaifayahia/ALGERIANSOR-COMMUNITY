<?php

namespace App\Notifications\Incubator;

use App\Enums\NotificationCategory;
use App\Models\PitchDay;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Projects\ProjectUrls;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * The member was added to the jury of a pitch day (Phase 7 contract §9): sent to the juror while they sit on it.
 */
#[DeleteWhenMissingModels]
class JurorAssigned extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public PitchDay $day,
        public User $actor,
    ) {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Projects;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $notifiable instanceof User
            && ! $notifiable->is($this->actor)
            && $notifiable->isActive()
            && $this->day->isJuror($notifiable);
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $notification = FilamentNotification::make()
            ->title(__('incubator.notifications.juror_assigned.title'))
            ->body(__('incubator.notifications.juror_assigned.body', [
                'title' => e($this->day->title),
                'date' => e($this->day->held_on->translatedFormat('j F Y')),
            ]))
            ->icon(Heroicon::OutlinedTrophy)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->day->uuid,
            ]);

        $url = $notifiable instanceof User ? app(ProjectUrls::class)->pitchJury($this->day, $notifiable) : null;

        return IncubatorNotificationTarget::withAction($notification, $url);
    }
}

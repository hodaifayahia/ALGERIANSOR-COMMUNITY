<?php

namespace App\Notifications\Incubator;

use App\Enums\NotificationCategory;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * A pitch day closed (Phase 7 contract §9): sent to the student of each entry with their rank and whether they won.
 */
#[DeleteWhenMissingModels]
class PitchDayResults extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public PitchEntry $entry,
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
        $journey = IncubatorNotificationTarget::journey($this->entry->mfi_journey_id);

        return $notifiable instanceof User
            && ! $notifiable->is($this->actor)
            && $notifiable->isActive()
            && $journey !== null
            && $journey->isOwnedBy($notifiable);
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $journey = IncubatorNotificationTarget::journey($this->entry->mfi_journey_id);
        $day = PitchDay::withoutInstitutionScope()->withTrashed()->find($this->entry->pitch_day_id);
        $key = match (true) {
            $this->entry->is_winner => 'winner',
            $this->entry->rank !== null => 'ranked',
            default => 'unranked',
        };

        $notification = FilamentNotification::make()
            ->title(__('incubator.notifications.pitch_results.title'))
            ->body(__('incubator.notifications.pitch_results.'.$key, [
                'title' => e((string) $day?->title),
                'rank' => (string) $this->entry->rank,
            ]))
            ->icon(Heroicon::OutlinedTrophy)
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $day?->uuid,
                'entry_uuid' => $this->entry->uuid,
            ]);

        $this->entry->is_winner ? $notification->success() : $notification->info();

        return IncubatorNotificationTarget::withJourneyAction($notification, $journey, $notifiable);
    }
}

<?php

namespace App\Notifications\Incubator;

use App\Enums\NotificationCategory;
use App\Models\MfiJourney;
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
 * A student chose the teacher as mentor, or the committee assigned them (Phase 7 contract §9): sent to the teacher
 * while they still mentor the journey. `viewData.actor_uuid` names the actor for the account purge.
 */
#[DeleteWhenMissingModels]
class MentorChosen extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public MfiJourney $journey,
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
            && $this->journey->isMentoredBy($notifiable);
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $student = $this->journey->student;

        $notification = FilamentNotification::make()
            ->title(__('incubator.notifications.mentor_chosen.title'))
            ->body(__('incubator.notifications.mentor_chosen.body', [
                'student' => e((string) $student?->display_name),
                'venture' => e((string) $this->journey->venture_name),
            ]))
            ->icon(Heroicon::OutlinedAcademicCap)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->journey->uuid,
            ]);

        return IncubatorNotificationTarget::withJourneyAction($notification, $this->journey, $notifiable);
    }
}

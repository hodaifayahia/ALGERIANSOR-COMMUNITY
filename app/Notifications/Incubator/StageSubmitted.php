<?php

namespace App\Notifications\Incubator;

use App\Enums\NotificationCategory;
use App\Models\MfiStageSubmission;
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
 * A student submitted an MFI stage (Phase 7 contract §9): sent to the mentor, else to the committee, while the
 * submission is pending and the recipient may still review it. `viewData.actor_uuid` names the student for the
 * account purge.
 */
#[DeleteWhenMissingModels]
class StageSubmitted extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public MfiStageSubmission $submission,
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
        $journey = IncubatorNotificationTarget::journey($this->submission->mfi_journey_id);

        return $notifiable instanceof User
            && ! $notifiable->is($this->actor)
            && $notifiable->isActive()
            && $journey !== null
            && $this->submission->isPending()
            && $notifiable->can('reviewStage', $journey);
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $journey = IncubatorNotificationTarget::journey($this->submission->mfi_journey_id);

        $notification = FilamentNotification::make()
            ->title(__('incubator.notifications.stage_submitted.title'))
            ->body(__('incubator.notifications.stage_submitted.body', [
                'student' => e($this->actor->display_name),
                'venture' => e((string) $journey?->venture_name),
                'stage' => e((string) $this->submission->stage->getLabel()),
            ]))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $journey?->uuid,
                'submission_uuid' => $this->submission->uuid,
            ]);

        return IncubatorNotificationTarget::withJourneyAction($notification, $journey, $notifiable);
    }
}

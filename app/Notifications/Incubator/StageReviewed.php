<?php

namespace App\Notifications\Incubator;

use App\Enums\NotificationCategory;
use App\Enums\StageSubmissionStatus;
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
 * The mentor or the committee approved or returned a stage submission (Phase 7 contract §9): sent to the student, with
 * the review note.
 */
#[DeleteWhenMissingModels]
class StageReviewed extends Notification implements CategorisedNotification, ShouldQueue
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
            && $journey->isOwnedBy($notifiable);
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $journey = IncubatorNotificationTarget::journey($this->submission->mfi_journey_id);
        $approved = $this->submission->status === StageSubmissionStatus::Approved;
        $key = $approved ? 'stage_approved' : 'stage_returned';

        $notification = FilamentNotification::make()
            ->title(__('incubator.notifications.'.$key.'.title'))
            ->body(__('incubator.notifications.'.$key.'.body', [
                'stage' => e((string) $this->submission->stage->getLabel()),
                'note' => e((string) $this->submission->review_note),
            ]))
            ->icon($approved ? Heroicon::OutlinedCheckBadge : Heroicon::OutlinedArrowUturnLeft)
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $journey?->uuid,
                'submission_uuid' => $this->submission->uuid,
            ]);

        $approved ? $notification->success() : $notification->warning();

        return IncubatorNotificationTarget::withJourneyAction($notification, $journey, $notifiable);
    }
}

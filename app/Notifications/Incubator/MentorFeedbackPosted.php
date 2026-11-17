<?php

namespace App\Notifications\Incubator;

use App\Enums\NotificationCategory;
use App\Models\MfiFeedback;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Str;

/**
 * The mentor (or the committee) posted feedback on the journey (Phase 7 contract §9): sent to the student.
 */
#[DeleteWhenMissingModels]
class MentorFeedbackPosted extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public MfiFeedback $feedback,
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
        $journey = IncubatorNotificationTarget::journey($this->feedback->mfi_journey_id);

        return $notifiable instanceof User
            && ! $notifiable->is($this->actor)
            && $notifiable->isActive()
            && $journey !== null
            && $journey->isOwnedBy($notifiable);
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $journey = IncubatorNotificationTarget::journey($this->feedback->mfi_journey_id);

        $notification = FilamentNotification::make()
            ->title(__('incubator.notifications.feedback_posted.title'))
            ->body(__('incubator.notifications.feedback_posted.body', [
                'author' => e($this->actor->display_name),
                'excerpt' => e(Str::limit($this->feedback->body, 140)),
            ]))
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $journey?->uuid,
                'feedback_uuid' => $this->feedback->uuid,
            ]);

        return IncubatorNotificationTarget::withJourneyAction($notification, $journey, $notifiable);
    }
}

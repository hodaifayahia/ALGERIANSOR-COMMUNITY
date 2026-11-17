<?php

namespace App\Notifications\Projects;

use App\Enums\NotificationCategory;
use App\Models\ProjectReview;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Projects\ProjectUrls;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Facades\Gate;

/**
 * An SRFP review to do (Phase 7 contract §9): sent to the reviewer when assigned, and again when a resubmission
 * reopens the review (ADR P7-D); dropped once the review is gone or submitted, or the reviewer can no longer score it.
 */
#[DeleteWhenMissingModels]
class ReviewAssigned extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public ProjectReview $review,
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
        if (! $notifiable instanceof User || $notifiable->is($this->actor)) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(function () use ($notifiable): bool {
            $review = ProjectReview::query()->find($this->review->getKey());

            return $review !== null && ! $review->isSubmitted() && Gate::forUser($notifiable)->allows('update', $review);
        });
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $project = $this->review->project;

        $notification = FilamentNotification::make()
            ->title(__('projects.notifications.review_assigned.title'))
            ->body(__('projects.notifications.review_assigned.body', ['project' => e((string) $project?->title)]))
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $project?->uuid,
                'review_uuid' => $this->review->uuid,
            ]);

        $url = $notifiable instanceof User ? app(ProjectUrls::class)->review($this->review, $notifiable) : null;

        return $url === null ? $notification : $notification->actions([
            Action::make('open')->label(__('projects.notifications.open'))->url($url)->markAsRead(),
        ]);
    }
}

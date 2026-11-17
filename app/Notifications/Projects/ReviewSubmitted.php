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

/**
 * A reviewer submitted an SRFP review (Phase 7 contract §9): sent to the committee (`Update:Project`, ADR P7-J), with
 * the recommendation and total; dropped when the recipient no longer holds the permission for the institution.
 */
#[DeleteWhenMissingModels]
class ReviewSubmitted extends Notification implements CategorisedNotification, ShouldQueue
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
            $project = ProjectReview::query()->find($this->review->getKey())?->project;

            return $project !== null
                && $notifiable->checkPermissionTo('Update:Project')
                && ($notifiable->canAccessAllInstitutions() || (int) $notifiable->institution_id === (int) $project->institution_id);
        });
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $project = $this->review->project;

        $notification = FilamentNotification::make()
            ->title(__('projects.notifications.review_submitted.title'))
            ->body(__('projects.notifications.review_submitted.body', [
                'project' => e((string) $project?->title),
                'recommendation' => (string) $this->review->recommendation?->getLabel(),
                'total' => number_format((float) $this->review->total, 2),
            ]))
            ->icon(Heroicon::OutlinedClipboardDocumentCheck)
            ->success()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $project?->uuid,
                'review_uuid' => $this->review->uuid,
            ]);

        $url = $notifiable instanceof User && $project !== null ? app(ProjectUrls::class)->committeeProject($project, $notifiable) : null;

        return $url === null ? $notification : $notification->actions([
            Action::make('open')->label(__('projects.notifications.open'))->url($url)->markAsRead(),
        ]);
    }
}

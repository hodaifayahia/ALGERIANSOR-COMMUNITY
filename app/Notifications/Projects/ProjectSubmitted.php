<?php

namespace App\Notifications\Projects;

use App\Enums\NotificationCategory;
use App\Models\Project;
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
 * An SRFP project was submitted or resubmitted (Phase 7 contract §9): sent to the committee (`Update:Project`, ADR
 * P7-J); dropped when the recipient no longer holds the permission for the project's institution.
 */
#[DeleteWhenMissingModels]
class ProjectSubmitted extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public Project $project,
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
            $project = Project::withoutInstitutionScope()->find($this->project->getKey());

            return $project !== null
                && $notifiable->checkPermissionTo('Update:Project')
                && ($notifiable->canAccessAllInstitutions() || (int) $notifiable->institution_id === (int) $project->institution_id);
        });
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $notification = FilamentNotification::make()
            ->title(__('projects.notifications.submitted.title'))
            ->body(__('projects.notifications.submitted.body', ['project' => e($this->project->title)]))
            ->icon(Heroicon::OutlinedInboxArrowDown)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->project->uuid,
            ]);

        $url = $notifiable instanceof User ? app(ProjectUrls::class)->committeeProject($this->project, $notifiable) : null;

        return $url === null ? $notification : $notification->actions([
            Action::make('open')->label(__('projects.notifications.open'))->url($url)->markAsRead(),
        ]);
    }
}

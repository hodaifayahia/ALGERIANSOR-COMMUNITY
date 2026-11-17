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
use Illuminate\Support\Facades\Gate;

/**
 * A student was added to an SRFP project team (Phase 7 contract §9): sent to the added student, queued after commit,
 * in their language; dropped once they left the team or can no longer view the project. `viewData.actor_uuid` names
 * the lead for the account purge.
 */
#[DeleteWhenMissingModels]
class ProjectMemberAdded extends Notification implements CategorisedNotification, ShouldQueue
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

            return $project !== null && $project->isMember($notifiable) && Gate::forUser($notifiable)->allows('view', $project);
        });
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $notification = FilamentNotification::make()
            ->title(__('projects.notifications.member_added.title'))
            ->body(__('projects.notifications.member_added.body', [
                'name' => e($this->actor->display_name),
                'project' => e($this->project->title),
            ]))
            ->icon(Heroicon::OutlinedLightBulb)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->project->uuid,
            ]);

        $url = $notifiable instanceof User ? app(ProjectUrls::class)->workspace($this->project, $notifiable) : null;

        return $url === null ? $notification : $notification->actions([
            Action::make('open')->label(__('projects.notifications.open'))->url($url)->markAsRead(),
        ]);
    }
}

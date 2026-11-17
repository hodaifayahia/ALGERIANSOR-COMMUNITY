<?php

namespace App\Notifications\Projects;

use App\Enums\NotificationCategory;
use App\Enums\ProjectStatus;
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
use Illuminate\Support\Str;

/**
 * An SRFP project changed status (Phase 7 contract §9, ADR P7-C): sent to the team except the actor, with a text per
 * new status and the decision note; dropped once the recipient left the team or can no longer view the project.
 */
#[DeleteWhenMissingModels]
class ProjectStatusChanged extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public Project $project,
        public ProjectStatus $from,
        public ProjectStatus $to,
        public ?string $note,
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
        $body = __('projects.notifications.status_changed.body.'.$this->to->value, ['project' => e($this->project->title)]);

        if ($this->note !== null) {
            $body .= ' '.__('projects.notifications.status_changed.note', ['note' => e(Str::limit($this->note, 300))]);
        }

        $notification = FilamentNotification::make()
            ->title(__('projects.notifications.status_changed.title', ['status' => $this->to->getLabel()]))
            ->body($body)
            ->icon(Heroicon::OutlinedLightBulb)
            ->color($this->to->getColor())
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->project->uuid,
                'status' => $this->to->value,
            ]);

        $url = $notifiable instanceof User ? app(ProjectUrls::class)->workspace($this->project, $notifiable) : null;

        return $url === null ? $notification : $notification->actions([
            Action::make('open')->label(__('projects.notifications.open'))->url($url)->markAsRead(),
        ]);
    }
}

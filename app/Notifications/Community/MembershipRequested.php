<?php

namespace App\Notifications\Community;

use App\Enums\NotificationCategory;
use App\Enums\SpaceMemberStatus;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Community\CommunityUrls;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * A member asked to join a space on request (Phase 4 contract §9): sent to its owner and coordinators. Database
 * channel only, queued after commit, in the recipient's language; dropped when the request is gone (withdrawn or
 * answered) or the recipient no longer manages the members. `viewData.actor_uuid` names the requester for the
 * account purge.
 */
#[DeleteWhenMissingModels]
class MembershipRequested extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(
        public SpaceMember $request,
        public Space $space,
        public User $actor,
    ) {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Community;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || $notifiable->is($this->actor)) {
            return false;
        }

        if ($this->request->fresh()?->status !== SpaceMemberStatus::Pending) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('manageMembers', $this->space),
        );
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('This notification is sent to members only.');
        }

        $notification = FilamentNotification::make()
            ->title(__('spaces.notifications.requested.title', ['name' => e($this->actor->display_name)]))
            ->body(__('spaces.notifications.requested.body', ['space' => e($this->space->name)]))
            ->icon(Heroicon::OutlinedHandRaised)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->space->uuid,
            ]);

        $url = app(CommunityUrls::class)->space($this->space, $notifiable);

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('spaces.notifications.requested.action'))
                    ->url($url.'?tab=members')
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }
}

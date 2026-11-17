<?php

namespace App\Notifications\Community;

use App\Enums\NotificationCategory;
use App\Models\Space;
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
 * A member was invited to join a space (Phase 4 contract §9): sent to the invitee. Database (+ mail by preference), queued
 * after commit, in the recipient's language; dropped when the invitation is no longer open. `viewData.actor_uuid`
 * names who invited.
 */
#[DeleteWhenMissingModels]
class SpaceInvitationReceived extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(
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

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('respondToInvitation', $this->space),
        );
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('This notification is sent to members only.');
        }

        $notification = FilamentNotification::make()
            ->title(__('spaces.notifications.invited.title', [
                'name' => e($this->actor->display_name),
                'space' => e($this->space->name),
            ]))
            ->body(__('spaces.notifications.invited.body'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->space->uuid,
            ]);

        $url = app(CommunityUrls::class)->space($this->space, $notifiable);

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('spaces.notifications.invited.action'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }
}

<?php

namespace App\Notifications\Community;

use App\Models\Space;
use App\Models\User;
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

/**
 * A member was invited to join a space (Phase 4 contract §9): sent to the invitee. Database channel only, queued
 * after commit, in the recipient's language; dropped when the invitation is no longer open. `viewData.actor_uuid`
 * names who invited.
 */
#[DeleteWhenMissingModels]
class SpaceInvitationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Space $space,
        public User $actor,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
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

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(User $notifiable): array
    {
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

        return $notification->getDatabaseMessage();
    }
}

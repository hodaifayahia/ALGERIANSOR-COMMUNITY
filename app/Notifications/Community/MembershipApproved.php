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
 * A join request was approved (Phase 4 contract §9): sent to the requester. Database (+ mail by preference), queued after
 * commit, in the recipient's language; sent only if the member can still see the space. `viewData.actor_uuid`
 * names the coordinator who approved it.
 */
#[DeleteWhenMissingModels]
class MembershipApproved extends Notification implements CategorisedNotification, ShouldQueue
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
            fn (): bool => Gate::forUser($notifiable)->allows('view', $this->space),
        );
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('This notification is sent to members only.');
        }

        $notification = FilamentNotification::make()
            ->title(__('spaces.notifications.approved.title', ['space' => e($this->space->name)]))
            ->body(__('spaces.notifications.approved.body'))
            ->icon(Heroicon::OutlinedCheckCircle)
            ->success()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->space->uuid,
            ]);

        $url = app(CommunityUrls::class)->space($this->space, $notifiable);

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('spaces.notifications.approved.action'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }
}

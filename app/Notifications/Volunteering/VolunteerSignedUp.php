<?php

namespace App\Notifications\Volunteering;

use App\Enums\NotificationCategory;
use App\Enums\VolunteerStatus;
use App\Models\Initiative;
use App\Models\InitiativeVolunteer;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Campus\CampusUrls;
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
 * A member signed up for an initiative (Phases 5-6 contract §9): sent to its supervisor, queued after commit, in the
 * supervisor's language; dropped when the member is no longer an active volunteer or the supervisor can no longer
 * manage the initiative. `viewData.actor_uuid` names the volunteer for the account purge.
 */
#[DeleteWhenMissingModels]
class VolunteerSignedUp extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public Initiative $initiative,
        public User $actor,
    ) {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Volunteering;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || $notifiable->is($this->actor)) {
            return false;
        }

        $stillVolunteer = InitiativeVolunteer::query()
            ->where('initiative_id', $this->initiative->getKey())
            ->where('user_id', $this->actor->getKey())
            ->where('status', VolunteerStatus::Active->value)
            ->exists();

        return $stillVolunteer && CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => Gate::forUser($notifiable)->allows('update', $this->initiative),
        );
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $notification = FilamentNotification::make()
            ->title(__('volunteering.notifications.signed_up.title', ['name' => e($this->actor->display_name)]))
            ->body(__('volunteering.notifications.signed_up.body', ['initiative' => e($this->initiative->title)]))
            ->icon(Heroicon::OutlinedHandRaised)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->initiative->uuid,
            ]);

        $url = $notifiable instanceof User ? app(CampusUrls::class)->initiative($this->initiative, $notifiable) : null;

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('volunteering.notifications.open'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }
}

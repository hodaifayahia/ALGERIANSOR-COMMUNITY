<?php

namespace App\Notifications\Volunteering;

use App\Enums\NotificationCategory;
use App\Models\Initiative;
use App\Models\User;
use App\Models\VolunteerHour;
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
 * A volunteer logged hours to review (Phases 5-6 contract §9): sent to the initiative's supervisor, queued after
 * commit, in the supervisor's language; dropped once the entry is gone or reviewed, or when the supervisor can no
 * longer review it. `viewData.actor_uuid` names the volunteer for the account purge.
 */
#[DeleteWhenMissingModels]
class VolunteerHoursSubmitted extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public VolunteerHour $hour,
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

        return CurrentInstitution::instance()->runUnrestricted(function () use ($notifiable): bool {
            $hour = VolunteerHour::withoutInstitutionScope()->find($this->hour->getKey());

            return $hour !== null && $hour->isPending() && Gate::forUser($notifiable)->allows('review', $hour);
        });
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $notification = FilamentNotification::make()
            ->title(__('volunteering.notifications.hours_submitted.title', ['name' => e($this->actor->display_name)]))
            ->body(__('volunteering.notifications.hours_submitted.body', [
                'hours' => self::hours($this->hour),
                'initiative' => e($this->initiative->title),
            ]))
            ->icon(Heroicon::OutlinedClock)
            ->info()
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $this->initiative->uuid,
                'hour_uuid' => $this->hour->uuid,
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

    /**
     * Hours without useless decimals (2, 2.5, 2.25).
     */
    public static function hours(VolunteerHour $hour): string
    {
        return rtrim(rtrim(number_format((float) $hour->hours, 2, '.', ''), '0'), '.');
    }
}

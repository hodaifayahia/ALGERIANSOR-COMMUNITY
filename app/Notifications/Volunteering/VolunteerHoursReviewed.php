<?php

namespace App\Notifications\Volunteering;

use App\Enums\HoursStatus;
use App\Enums\NotificationCategory;
use App\Models\Initiative;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Campus\CampusUrls;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * The supervisor approved or rejected logged hours (Phases 5-6 contract §9): sent to the volunteer, queued after
 * commit, in the volunteer's language, with the rejection note. Dropped once the entry is gone.
 */
#[DeleteWhenMissingModels]
class VolunteerHoursReviewed extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(
        public VolunteerHour $hour,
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
        return $notifiable instanceof User
            && ! $notifiable->is($this->actor)
            && $this->hour->user_id === (int) $notifiable->getKey()
            && $notifiable->isActive();
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $approved = $this->hour->status === HoursStatus::Approved;
        $initiative = Initiative::withoutInstitutionScope()->withTrashed()->find($this->hour->initiative_id);
        $replace = [
            'hours' => VolunteerHoursSubmitted::hours($this->hour),
            'initiative' => e($initiative->title ?? ''),
            'note' => e((string) $this->hour->review_note),
        ];

        $notification = FilamentNotification::make()
            ->title(__($approved ? 'volunteering.notifications.hours_approved.title' : 'volunteering.notifications.hours_rejected.title'))
            ->body(__($approved ? 'volunteering.notifications.hours_approved.body' : 'volunteering.notifications.hours_rejected.body', $replace))
            ->icon($approved ? Heroicon::OutlinedCheckBadge : Heroicon::OutlinedXCircle)
            ->viewData([
                'actor_uuid' => $this->actor->uuid,
                'target_uuid' => $initiative?->uuid,
                'hour_uuid' => $this->hour->uuid,
            ]);

        $approved ? $notification->success() : $notification->warning();

        $url = $initiative !== null && ! $initiative->trashed() && $notifiable instanceof User
            ? app(CampusUrls::class)->initiative($initiative, $notifiable)
            : null;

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

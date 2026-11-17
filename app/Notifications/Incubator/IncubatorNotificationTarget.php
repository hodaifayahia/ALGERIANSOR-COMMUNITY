<?php

namespace App\Notifications\Incubator;

use App\Models\MfiJourney;
use App\Models\User;
use App\Support\Projects\ProjectUrls;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;

/**
 * Shared look-ups of the incubator notifications: the journey (unscoped, queued context) and the "open" action that
 * leads each recipient to the journey view of their panel.
 */
final class IncubatorNotificationTarget
{
    public static function journey(int $journeyId): ?MfiJourney
    {
        return MfiJourney::withoutInstitutionScope()->find($journeyId);
    }

    public static function withJourneyAction(FilamentNotification $notification, ?MfiJourney $journey, object $notifiable): FilamentNotification
    {
        $url = $journey !== null && $notifiable instanceof User
            ? app(ProjectUrls::class)->journey($journey, $notifiable)
            : null;

        return self::withAction($notification, $url);
    }

    public static function withAction(FilamentNotification $notification, ?string $url): FilamentNotification
    {
        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('incubator.notifications.open'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }
}

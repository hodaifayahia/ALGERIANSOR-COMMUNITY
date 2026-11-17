<?php

namespace App\Notifications\Recognition;

use App\Enums\NotificationCategory;
use App\Filament\Shared\Pages\Recognition\MyAchievements;
use App\Models\Badge;
use App\Models\User;
use App\Models\UserBadge;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * A member earned a badge, automatically or by an administrator (Phase 8 contract §9): sent to the holder, queued after
 * commit, in their language, while they still hold the badge; leads to MyAchievements of their panel.
 */
#[DeleteWhenMissingModels]
class BadgeEarned extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(public Badge $badge)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Recognition;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return $notifiable instanceof User
            && $notifiable->isActive()
            && ! $this->badge->trashed()
            && UserBadge::query()
                ->where('badge_id', $this->badge->getKey())
                ->where('user_id', $notifiable->getKey())
                ->exists();
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $notification = FilamentNotification::make()
            ->title(__('recognition.notifications.badge_earned.title'))
            ->body(__('recognition.notifications.badge_earned.body', ['badge' => e($this->badge->name)]))
            ->icon(Heroicon::OutlinedTrophy)
            ->success()
            ->viewData(['target_uuid' => $this->badge->uuid]);

        $panel = $notifiable instanceof User ? $notifiable->homePanelId() : null;

        if (in_array($panel, ['student', 'teacher'], true)) {
            $notification->actions([
                Action::make('open')
                    ->label(__('recognition.notifications.open'))
                    ->url(MyAchievements::getUrl(panel: $panel))
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }
}

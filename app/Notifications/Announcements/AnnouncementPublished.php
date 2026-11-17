<?php

namespace App\Notifications\Announcements;

use App\Enums\AnnouncementPriority;
use App\Enums\NotificationCategory;
use App\Models\Announcement;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Announcements\AnnouncementTargeting;
use App\Support\Campus\CampusUrls;
use App\Support\Community\ContentSanitizer;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

/**
 * An announcement was published (ADR P56-I): sent once to its audience by AnnouncementService::dispatchDue(). In-app
 * always; e-mail per the member's `announcements` preference, forced for urgent announcements (ADR P56-G) but never
 * to inactive members or unverified addresses. Queued after commit, in the recipient's language; dropped when the
 * announcement is gone, expired or no longer targets the recipient, and never sent to its author.
 */
#[DeleteWhenMissingModels]
class AnnouncementPublished extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference {
        via as preferredChannels;
    }

    public function __construct(public Announcement $announcement)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Announcements;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = $this->preferredChannels($notifiable);

        if ($notifiable instanceof User && (! $notifiable->isActive() || $notifiable->email_verified_at === null)) {
            return array_values(array_diff($channels, ['mail']));
        }

        return $channels;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || $notifiable->getKey() === $this->announcement->author_id) {
            return false;
        }

        return CurrentInstitution::instance()->runUnrestricted(
            fn (): bool => app(AnnouncementTargeting::class)->includes($notifiable, $this->announcement),
        );
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $announcement = $this->announcement;
        $urgent = $announcement->priority === AnnouncementPriority::Urgent;

        $notification = FilamentNotification::make()
            ->title(__($urgent ? 'announcements.notifications.published.title_urgent' : 'announcements.notifications.published.title', [
                'title' => e($announcement->title),
            ]))
            ->body(e(app(ContentSanitizer::class)->excerpt((string) $announcement->body, 160)))
            ->icon(Heroicon::OutlinedMegaphone)
            ->iconColor($announcement->priority->getColor())
            ->viewData(array_filter([
                'target_uuid' => $announcement->uuid,
                'actor_uuid' => $announcement->author()->value('uuid'),
            ]));

        $url = $notifiable instanceof User ? app(CampusUrls::class)->announcement($announcement, $notifiable) : null;

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('announcements.notifications.published.action'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }

    protected function forcesMail(): bool
    {
        return $this->announcement->priority->forcesMail();
    }
}

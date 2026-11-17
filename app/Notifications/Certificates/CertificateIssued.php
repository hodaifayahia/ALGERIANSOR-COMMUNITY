<?php

namespace App\Notifications\Certificates;

use App\Enums\NotificationCategory;
use App\Filament\Shared\Pages\Certificates\MyCertificates;
use App\Models\Certificate;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Throwable;

/**
 * A certificate was issued to a member (Phase 8 contract §9): sent to the holder, one per new certificate, queued after
 * commit, in their language (`recognition` category). Dropped when the certificate was revoked meanwhile or no longer
 * belongs to the recipient; links to MyCertificates in the holder's student or teacher panel.
 */
#[DeleteWhenMissingModels]
class CertificateIssued extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable, SendsByPreference;

    public function __construct(public Certificate $certificate)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Recognition;
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        if (! $notifiable instanceof User || $notifiable->getKey() !== $this->certificate->user_id) {
            return false;
        }

        /** Re-read unscoped: the queue worker runs outside the holder's institution context. */
        return Certificate::withoutInstitutionScope()
            ->whereKey($this->certificate->getKey())
            ->whereNull('revoked_at')
            ->exists();
    }

    public function toFilament(object $notifiable): FilamentNotification
    {
        $notification = FilamentNotification::make()
            ->title(__('certificates.notifications.issued.title'))
            ->body(e($this->certificate->getTranslation('title', app()->getLocale())))
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->success()
            ->viewData(['target_uuid' => $this->certificate->uuid]);

        $url = $notifiable instanceof User ? $this->myCertificatesUrl($notifiable) : null;

        if ($url !== null) {
            $notification->actions([
                Action::make('open')
                    ->label(__('certificates.notifications.issued.action'))
                    ->url($url)
                    ->markAsRead(),
            ]);
        }

        return $notification;
    }

    private function myCertificatesUrl(User $user): ?string
    {
        $panel = $user->homePanelId();

        if (! in_array($panel, ['student', 'teacher'], true)) {
            return null;
        }

        try {
            return MyCertificates::getUrl(panel: $panel);
        } catch (Throwable) {
            return null;
        }
    }
}

<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Notifications\NotificationPreferences;
use App\Support\Notifications\PreferenceAwareMail;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Messages\MailMessage;
use LogicException;

/**
 * Delivery of a categorised notification (ADR P56-G): always the database channel, plus e-mail when the member wants
 * it for the category (or the notification forces it). The in-app payload and the e-mail are both built from
 * toFilament(), so they always say the same thing.
 *
 * @phpstan-require-implements CategorisedNotification
 */
trait SendsByPreference
{
    abstract public function toFilament(object $notifiable): FilamentNotification;

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ($notifiable instanceof User
            && ($this->forcesMail() || app(NotificationPreferences::class)->wantsMail($notifiable, static::category()))) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->toFilament($notifiable)
            ->viewData(['category' => static::category()->value])
            ->getDatabaseMessage();
    }

    public function toMail(object $notifiable): MailMessage
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('Categorised notifications are e-mailed to members only.');
        }

        return PreferenceAwareMail::fromFilament($this->toFilament($notifiable), $notifiable);
    }

    /**
     * Whether the e-mail is sent whatever the member's preference (urgent announcements).
     */
    protected function forcesMail(): bool
    {
        return false;
    }
}

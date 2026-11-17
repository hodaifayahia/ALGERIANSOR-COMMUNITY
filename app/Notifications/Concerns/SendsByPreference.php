<?php

namespace App\Notifications\Concerns;

use App\Models\User;
use App\Notifications\Channels\FcmChannel;
use App\Notifications\Contracts\CategorisedNotification;
use App\Support\Notifications\NotificationPreferences;
use App\Support\Notifications\PreferenceAwareMail;
use App\Support\Push\FcmClient;
use App\Support\Push\PushMessage;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Str;
use LogicException;

/**
 * Delivery of a categorised notification (ADR P56-G): always the database channel, plus e-mail when the member wants
 * it for the category (or the notification forces it), plus a push to the member's devices when FCM is configured
 * (Phase 10 ADR-127/128). The in-app payload, the e-mail and the push are all built from toFilament(), so they always
 * say the same thing.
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

        if ($notifiable instanceof User
            && app(FcmClient::class)->enabled()
            && $notifiable->devices()->exists()) {
            $channels[] = FcmChannel::class;
        }

        return $channels;
    }

    /**
     * The push message mirrors the in-app notification (ADR-128): plain-text title and body (180 characters at most)
     * and the first action URL on this site's host, in the member's locale.
     */
    public function toFcm(object $notifiable): PushMessage
    {
        $notification = $this->toFilament($notifiable);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $url = null;

        foreach ($notification->getActions() as $action) {
            $actionUrl = $action instanceof Action ? $action->getUrl() : null;

            if (is_string($actionUrl) && is_string($appHost) && parse_url($actionUrl, PHP_URL_HOST) === $appHost) {
                $url = $actionUrl;

                break;
            }
        }

        return new PushMessage(
            title: $this->plainPushText($notification->getTitle()),
            body: Str::limit($this->plainPushText($notification->getBody()), 180),
            url: $url,
            category: static::category()->value,
        );
    }

    private function plainPushText(?string $text): string
    {
        return trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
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

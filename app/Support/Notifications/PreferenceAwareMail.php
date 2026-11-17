<?php

namespace App\Support\Notifications;

use App\Models\User;
use App\Support\Campus\CampusUrls;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * The e-mail twin of an in-app notification (ADR P56-G): subject = title, one line = body as plain text, the first
 * action as a button (absolute URL), and a footer pointing to the notification settings.
 */
final class PreferenceAwareMail
{
    public static function fromFilament(FilamentNotification $notification, User $user): MailMessage
    {
        $title = self::plain((string) $notification->getTitle());
        $body = self::plain((string) $notification->getBody());

        $mail = (new MailMessage)->subject($title)->greeting($title);

        if ($body !== '') {
            $mail->line($body);
        }

        foreach ($notification->getActions() as $action) {
            if (! $action instanceof Action) {
                continue;
            }

            $url = $action->getUrl();

            if (is_string($url) && $url !== '') {
                $mail->action(self::plain((string) $action->getLabel()), url($url));

                break;
            }
        }

        return $mail->line(__('notifications.mail.footer', [
            'url' => app(CampusUrls::class)->notificationCenter($user),
        ]));
    }

    /**
     * Text without tags or HTML entities (titles and bodies are escaped for the in-app list).
     */
    private static function plain(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}

<?php

namespace App\Notifications\PublicSite;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\HtmlString;
use Symfony\Component\Mime\Email;

/**
 * The double opt-in e-mail of the newsletter (Phase 3 contract §8.2, Law 18-07). Sent to the address only
 * (`Notification::route('mail', …)`: subscribers have no account), in the newsletter language chosen in the form, after
 * the subscription commits. The confirmation link is a temporary signed URL built when the mail is rendered
 * (`asr.privacy.newsletter_confirmation_hours`).
 *
 * The copy describes what happens and what to do when the request was not made by the recipient; it promises nothing
 * about the content of future newsletters.
 */
class NewsletterConfirmation extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * An address unsubscribed (deleted) before the queue runs gets no mail.
     */
    public bool $deleteWhenMissingModels = true;

    public function __construct(public NewsletterSubscriber $subscriber)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Besides the confirmation button, the mail carries the subscriber's unsubscribe link (signed, no expiry): in the
     * body, and in the `List-Unsubscribe` and `List-Unsubscribe-Post` headers so mail clients offer one-click
     * unsubscribing (RFC 8058; the signed POST route is CSRF-exempt). Following it erases the address at once, whether
     * or not it was confirmed, as the privacy notice promises for every e-mail.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $unsubscribeUrl = $this->subscriber->unsubscribeUrl();

        return (new MailMessage)
            ->subject(__('engagement.newsletter.mail.subject'))
            ->greeting(__('engagement.newsletter.mail.greeting'))
            ->line(__('engagement.newsletter.mail.intro'))
            ->line(__('engagement.newsletter.mail.action_intro'))
            ->action(__('engagement.newsletter.mail.button'), $this->subscriber->confirmationUrl())
            ->line(__('engagement.newsletter.mail.expiry', ['hours' => (int) config('asr.privacy.newsletter_confirmation_hours', 48)]))
            ->line(__('engagement.newsletter.mail.ignore'))
            ->line(__('engagement.newsletter.mail.why'))
            ->line(__('engagement.newsletter.mail.unsubscribe'))
            ->line(self::markdownLink(__('engagement.newsletter.mail.unsubscribe_link'), $unsubscribeUrl))
            ->salutation(__('engagement.newsletter.mail.signature'))
            ->withSymfonyMessage(static function (Email $message) use ($unsubscribeUrl): void {
                $message->getHeaders()
                    ->addTextHeader('List-Unsubscribe', '<'.$unsubscribeUrl.'>')
                    ->addTextHeader('List-Unsubscribe-Post', 'List-Unsubscribe=One-Click');
            });
    }

    /**
     * A Markdown link line for the mail template. It is passed as Htmlable so the template does not encode its
     * brackets; the label is escaped here instead (the HTML part renders it as a link, the text part shows the URL).
     */
    protected static function markdownLink(string $label, string $url): HtmlString
    {
        return new HtmlString('['.e($label).']('.$url.')');
    }
}

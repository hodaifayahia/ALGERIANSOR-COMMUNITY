<?php

namespace App\Notifications\Partners;

use App\Models\PartnerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Acknowledgment sent to the applicant of a "Become a partner" application (ADR-044, D22).
 *
 * The applicant has no account: the application itself is the notifiable (mail routed to `contact_email`, rendered in
 * the locale the form was sent in). The e-mail says what happens next and how the data are used, and carries the
 * signed withdrawal link. Copy describes platform mechanics only (contract §7.7). Queued after the store commits.
 */
class PartnerApplicationReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct()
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

    public function toMail(PartnerApplication $notifiable): MailMessage
    {
        $app = __('asr.name');

        return (new MailMessage)
            ->subject(__('become-partner.mail.received.subject'))
            ->greeting(__('become-partner.mail.greeting', ['name' => $notifiable->contact_name]))
            ->line(__('become-partner.mail.received.intro', ['organization' => $notifiable->organization_name, 'app' => $app]))
            ->line(__('become-partner.mail.received.next'))
            ->line(__('become-partner.mail.received.data'))
            ->line(__('become-partner.mail.received.withdraw'))
            ->action(__('become-partner.mail.received.withdraw_action'), $notifiable->withdrawalUrl())
            ->line(__('become-partner.mail.received.withdraw_expiry', ['days' => (int) config('asr.partners.withdraw_link_days')]))
            ->line(__('become-partner.mail.received.ignore'))
            ->salutation(__('become-partner.mail.salutation', ['app' => $app]));
    }
}

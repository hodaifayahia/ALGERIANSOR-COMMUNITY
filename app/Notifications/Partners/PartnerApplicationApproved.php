<?php

namespace App\Notifications\Partners;

use App\Actions\Partners\InvitationLink;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an applicant that the partner application was approved and carries the single-use invitation link (D12)
 * that verifies the e-mail address and leads to choosing a password.
 *
 * Sent to the application on approval (routed to `contact_email`) and to the partner account when an administrator
 * resends the invitation. Queued after the surrounding transaction commits and rendered in the notifiable's preferred
 * locale (the application's or the account's language). Platform mechanics only (contract §7.7).
 */
class PartnerApplicationApproved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $invitationUrl,
        public readonly string $organizationName,
        public readonly string $contactName,
    ) {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('partners.mail.approved.subject', ['app' => __('asr.short_name')]))
            ->greeting(__('partners.mail.greeting', ['name' => $this->contactName]))
            ->line(__('partners.mail.approved.line', ['organization' => $this->organizationName]))
            ->line(__('partners.mail.approved.account'))
            ->action(__('partners.mail.approved.action'), $this->invitationUrl)
            ->line(__('partners.mail.approved.expiry', ['days' => InvitationLink::validityDays()]))
            ->line(__('partners.mail.approved.single_use'))
            ->salutation(__('partners.mail.salutation', ['app' => __('asr.name')]));
    }
}

<?php

namespace App\Notifications\Partners;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an applicant that the partner application was not accepted, with the reason given by the administrator.
 *
 * Sent to the application (routed to `contact_email`), queued after the surrounding transaction commits and rendered
 * in the application's language. Platform mechanics only (contract §7.7), plus how long the application is kept.
 */
class PartnerApplicationRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $reason,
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
            ->subject(__('partners.mail.rejected.subject', ['app' => __('asr.short_name')]))
            ->greeting(__('partners.mail.greeting', ['name' => $this->contactName]))
            ->line(__('partners.mail.rejected.line', ['organization' => $this->organizationName]))
            ->line(__('partners.mail.rejected.reason', ['reason' => $this->reason]))
            ->line(__('partners.mail.rejected.retention', ['days' => (int) config('asr.partners.rejected_retention_days')]))
            ->salutation(__('partners.mail.salutation', ['app' => __('asr.name')]));
    }
}

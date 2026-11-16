<?php

namespace App\Notifications\Admin;

use App\Models\User;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when an administrator rejects a pending account, with the reason given by the administrator.
 *
 * Queued after the surrounding transaction commits and rendered in the member's preferred locale.
 * Rejected members cannot sign in, so the mail carries the full message.
 */
class TeacherAccountRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly ?string $reason = null)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject(__('admin.notifications.account_rejected.subject', ['app' => __('asr.short_name')]))
            ->greeting(__('admin.notifications.greeting', ['name' => $notifiable->display_name]))
            ->line(__('admin.notifications.account_rejected.line'));

        if (filled($this->reason)) {
            $message->line(__('admin.notifications.account_rejected.reason', ['reason' => $this->reason]));
        }

        return $message
            ->line(__('admin.notifications.account_rejected.outro'))
            ->salutation(__('admin.notifications.salutation', ['app' => __('asr.name')]));
    }

    /**
     * Filament's database notification format, shown in the panel's notification drawer.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(User $notifiable): array
    {
        $body = __('admin.notifications.account_rejected.body');

        if (filled($this->reason)) {
            $body .= ' '.__('admin.notifications.account_rejected.reason', ['reason' => $this->reason]);
        }

        return FilamentNotification::make()
            ->title(__('admin.notifications.account_rejected.title'))
            ->body($body)
            ->icon(Heroicon::OutlinedXCircle)
            ->danger()
            ->getDatabaseMessage();
    }
}

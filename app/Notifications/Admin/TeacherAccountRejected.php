<?php

namespace App\Notifications\Admin;

use App\Enums\NotificationCategory;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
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
class TeacherAccountRejected extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(public readonly ?string $reason = null)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Account;
    }

    /**
     * A rejected member is not active and cannot sign in: the e-mail is their only way to learn the decision.
     */
    protected function forcesMail(): bool
    {
        return true;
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
     */
    public function toFilament(object $notifiable): FilamentNotification
    {
        $body = __('admin.notifications.account_rejected.body');

        if (filled($this->reason)) {
            $body .= ' '.__('admin.notifications.account_rejected.reason', ['reason' => $this->reason]);
        }

        return FilamentNotification::make()
            ->title(__('admin.notifications.account_rejected.title'))
            ->body($body)
            ->icon(Heroicon::OutlinedXCircle)
            ->danger();
    }
}

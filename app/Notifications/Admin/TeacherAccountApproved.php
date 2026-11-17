<?php

namespace App\Notifications\Admin;

use App\Enums\NotificationCategory;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use LogicException;

/**
 * Sent when an administrator approves a pending account (teachers, and staff when approval is required).
 *
 * Queued after the surrounding transaction commits. Laravel renders it in the member's preferred
 * locale (User implements HasLocalePreference), for the mail and the panel notification alike.
 */
class TeacherAccountApproved extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct()
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Account;
    }

    /**
     * The approval e-mail is the account's opening message: it is sent even before the address is verified.
     */
    protected function forcesMail(): bool
    {
        return true;
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('admin.notifications.account_approved.subject', ['app' => __('asr.short_name')]))
            ->greeting(__('admin.notifications.greeting', ['name' => $notifiable->display_name]))
            ->line(__('admin.notifications.account_approved.line'))
            ->action(__('admin.notifications.account_approved.action'), $notifiable->homeUrl())
            ->line(__('admin.notifications.account_approved.outro'))
            ->salutation(__('admin.notifications.salutation', ['app' => __('asr.name')]));
    }

    /**
     * Filament's database notification format, shown in the panel's notification drawer.
     */
    public function toFilament(object $notifiable): FilamentNotification
    {
        if (! $notifiable instanceof User) {
            throw new LogicException('This notification is sent to members only.');
        }

        return FilamentNotification::make()
            ->title(__('admin.notifications.account_approved.title'))
            ->body(__('admin.notifications.account_approved.body'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->success()
            ->actions([
                Action::make('open')
                    ->label(__('admin.notifications.account_approved.action'))
                    ->url($notifiable->homeUrl())
                    ->markAsRead(),
            ]);
    }
}

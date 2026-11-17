<?php

namespace App\Notifications\Members;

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
 * Sent when an administrator records a member's graduation (GraduateMember): the account now shows alumni status,
 * the academic history stays, the hub stays the same. The copy describes platform mechanics only (contract §7.7).
 *
 * Queued after the surrounding transaction commits. Laravel renders it in the member's preferred locale (User
 * implements HasLocalePreference), for the mail and the panel notification alike.
 */
class MemberGraduated extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(public readonly int $graduationYear)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Account;
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('alumni.notifications.graduated.subject', ['app' => __('asr.short_name')]))
            ->greeting(__('alumni.notifications.greeting', ['name' => $notifiable->display_name]))
            ->line(__('alumni.notifications.graduated.line', ['year' => $this->graduationYear]))
            ->line(__('alumni.notifications.graduated.history'))
            ->line(__('alumni.notifications.graduated.later'))
            ->action(__('alumni.notifications.graduated.action'), $notifiable->homeUrl())
            ->line(__('alumni.notifications.graduated.outro'))
            ->salutation(__('alumni.notifications.salutation', ['app' => __('asr.name')]));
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
            ->title(__('alumni.notifications.graduated.title'))
            ->body(__('alumni.notifications.graduated.body', ['year' => $this->graduationYear]))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->success()
            ->actions([
                Action::make('open')
                    ->label(__('alumni.notifications.graduated.action'))
                    ->url($notifiable->homeUrl())
                    ->markAsRead(),
            ]);
    }
}

<?php

namespace App\Notifications\Members;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when an administrator records a member's graduation (GraduateMember): the account now shows alumni status,
 * the academic history stays, the hub stays the same. The copy describes platform mechanics only (contract §7.7).
 *
 * Queued after the surrounding transaction commits. Laravel renders it in the member's preferred locale (User
 * implements HasLocalePreference), for the mail and the panel notification alike.
 */
class MemberGraduated extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $graduationYear)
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
     *
     * @return array<string, mixed>
     */
    public function toDatabase(User $notifiable): array
    {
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
            ])
            ->getDatabaseMessage();
    }
}

<?php

namespace App\Notifications\Partners;

use App\Enums\NotificationCategory;
use App\Enums\PartnershipInterest;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Models\PartnerApplication;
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

/**
 * Sent to the active national administrators who may decide on partner applications (`Approve:PartnerApplication`)
 * when a "Become a partner" application arrives (ADR-044). Never to institution administrators: partners are
 * platform-level (D11).
 *
 * Database (Filament bell of the admin panel) + mail, each in the administrator's own language, after the store
 * commits. Minimal data: the organisation's name, type and intended contributions; the contact details stay in the
 * admin panel. The database entry keeps the application's UUID (`viewData.partner_application_uuid`) so that the
 * retention command can find it with the application.
 */
class NewPartnerApplication extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(public PartnerApplication $application)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Administration;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $greeting = $notifiable instanceof User
            ? __('become-partner.mail.greeting', ['name' => $notifiable->display_name])
            : __('become-partner.mail.greeting_generic');

        return (new MailMessage)
            ->subject(__('become-partner.mail.new.subject', ['organization' => $this->application->organization_name]))
            ->greeting($greeting)
            ->line(__('become-partner.mail.new.intro', [
                'organization' => $this->application->organization_name,
                'type' => $this->application->organization_type->getLabel(),
            ]))
            ->line(__('become-partner.mail.new.interests', ['interests' => $this->interestLabels()]))
            ->action(__('become-partner.mail.new.action'), $this->reviewUrl())
            ->line(__('become-partner.mail.new.outro'))
            ->salutation(__('become-partner.mail.salutation', ['app' => __('asr.name')]));
    }

    /**
     * Filament's database notification format, shown in the admin panel's notification drawer.
     *
     * The drawer renders the body as sanitised HTML, which keeps links, images and inline styles, and the translator
     * does not escape replacements: the organisation name typed in the public form is escaped so it shows as text.
     */
    public function toFilament(object $notifiable): FilamentNotification
    {
        return FilamentNotification::make()
            ->title(__('become-partner.notifications.new.title'))
            ->body(__('become-partner.notifications.new.body', ['organization' => e($this->application->organization_name)]))
            ->icon(Heroicon::OutlinedInboxArrowDown)
            ->info()
            ->actions([
                Action::make('review')
                    ->label(__('become-partner.notifications.new.action'))
                    ->url($this->reviewUrl())
                    ->markAsRead(),
            ])
            ->viewData(['partner_application_uuid' => $this->application->uuid]);
    }

    /**
     * The intended contributions in the recipient's language, separated by the locale's list separator.
     */
    protected function interestLabels(): string
    {
        return $this->application->interests
            ->map(fn (PartnershipInterest $interest): string => $interest->getLabel())
            ->implode(app()->getLocale() === 'ar' ? '، ' : ', ');
    }

    protected function reviewUrl(): string
    {
        return PartnerApplicationResource::getUrl('index', panel: 'admin');
    }
}

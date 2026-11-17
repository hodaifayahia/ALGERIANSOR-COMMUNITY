<?php

namespace App\Notifications\Auth;

use App\Enums\NotificationCategory;
use App\Models\User;
use App\Notifications\Concerns\SendsByPreference;
use App\Notifications\Contracts\CategorisedNotification;
use App\Settings\GeneralSettings;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification as FilamentNotification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Route;

/**
 * Sent when a member who needs approval signs up: a teacher while their institution's `teachers_require_approval`
 * is on (and a staff member while `staff_require_approval` is on). The recipients are that institution's active
 * administrators who may approve accounts, else the active national administrators (CreateNewUser::approversFor()),
 * so the message names the institution.
 *
 * Database (Filament bell of the admin panel) + mail. Laravel renders both in each administrator's own
 * language (User implements HasLocalePreference), after the registration transaction has committed.
 */
class NewTeacherAwaitingApproval extends Notification implements CategorisedNotification, ShouldQueue
{
    use Queueable;
    use SendsByPreference;

    public function __construct(public User $member)
    {
        $this->afterCommit();
    }

    public static function category(): NotificationCategory
    {
        return NotificationCategory::Administration;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $profile = $this->member->loadMissing(['profile.faculty', 'profile.department'])->profile;
        $site = GeneralSettings::translatedOrDefault('site_name');

        $message = (new MailMessage)
            ->subject(__('account.mail.new_member.subject', ['name' => $this->member->display_name]))
            ->greeting(__('account.mail.greeting', ['name' => $notifiable instanceof User ? $notifiable->display_name : '']))
            ->line(__('account.mail.new_member.intro', [
                'name' => $this->member->display_name,
                'email' => $this->member->email,
                'member_type' => $this->memberTypeLabel(),
            ]));

        if (($institution = $this->institutionName()) !== null) {
            $message->line(__('account.mail.new_member.institution', ['institution' => $institution]));
        }

        if ($profile?->faculty !== null) {
            $message->line(__('account.mail.new_member.faculty', ['faculty' => $profile->faculty->name]));
        }

        if ($profile?->department !== null) {
            $message->line(__('account.mail.new_member.department', ['department' => $profile->department->name]));
        }

        return $message
            ->action(__('account.mail.new_member.action'), $this->reviewUrl())
            ->line(__('account.mail.new_member.outro'))
            ->salutation(__('account.mail.salutation', ['site' => $site]));
    }

    /**
     * A Filament database notification (shown in the admin panel's notification bell). It names the
     * member, so it keeps the member's public UUID (`viewData.member_uuid`): the account purge
     * (PurgeDeletedAccount) finds and erases it with the account, whatever the review link points to.
     *
     * The bell renders the body as sanitised HTML, which keeps links, images and inline styles, and the translator does
     * not escape replacements: the name typed at sign-up and the institution name are escaped so they show as text.
     */
    public function toFilament(object $notifiable): FilamentNotification
    {
        return FilamentNotification::make()
            ->title(__('account.notifications.new_member.title'))
            ->body(__('account.notifications.new_member.body', [
                'name' => e($this->member->display_name),
                'member_type' => e($this->memberTypeLabel()),
                'institution' => e($this->institutionName() ?? ''),
            ]))
            ->icon(Heroicon::OutlinedUserPlus)
            ->warning()
            ->actions([
                Action::make('review')
                    ->label(__('account.notifications.new_member.action'))
                    ->url($this->reviewUrl())
                    ->markAsRead(),
            ])
            ->viewData(['member_uuid' => $this->member->uuid]);
    }

    /**
     * The member's institution, in the recipient's language (the relation is unscoped: naming one's institution is
     * never a leak, and the queue worker may run without an institution view).
     */
    protected function institutionName(): ?string
    {
        $name = $this->member->loadMissing('institution')->institution?->name;

        return is_string($name) && $name !== '' ? $name : null;
    }

    protected function memberTypeLabel(): string
    {
        return $this->member->loadMissing('profile')->profile?->member_type->getLabel() ?? '';
    }

    /**
     * The member's page in the admin users resource when it exists (B4), else the admin panel.
     */
    protected function reviewUrl(): string
    {
        foreach (['view', 'edit'] as $page) {
            $routeName = "filament.admin.resources.users.{$page}";

            if (Route::has($routeName)) {
                return route($routeName, ['record' => $this->member]);
            }
        }

        if (Route::has('filament.admin.resources.users.index')) {
            return route('filament.admin.resources.users.index');
        }

        return Filament::getPanel('admin')?->getUrl() ?? url('/admin');
    }
}

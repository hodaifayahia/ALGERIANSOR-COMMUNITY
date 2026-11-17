<?php

namespace App\Filament\Shared\Pages\Notifications;

use App\Enums\NotificationCategory;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Support\Messaging\MessagingAccess;
use App\Support\Notifications\NotificationPreferences;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;

/**
 * Notification settings (Phases 5-6 contract §8.1, ADR P56-G): the e-mail choice per category (in-app delivery is
 * always on; the account category is locked on), and for teachers the open inbox that lets any student of their
 * institution message them (`user_profiles.open_inbox`). In every panel, reached from the user menu.
 *
 * @property-read Schema $form
 */
class NotificationSettings extends Page
{
    use CampusPage;

    protected static ?string $slug = 'notifications/settings';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.notifications.notification-settings';

    protected Width|string|null $maxContentWidth = Width::ThreeExtraLarge;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return static::campusUser() !== null;
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'notifications.settings';
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.notification_settings');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.notification_settings');
    }

    public function mount(NotificationPreferences $preferences): void
    {
        abort_unless(static::canAccess(), 403);

        $member = $this->getMember();

        $this->form->fill([
            'mail' => $preferences->all($member),
            'open_inbox' => (bool) $member->profile?->open_inbox,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $toggles = [];

        foreach (NotificationCategory::cases() as $category) {
            $toggles[] = Toggle::make('mail.'.$category->value)
                ->label($category->getLabel())
                ->helperText($category->description())
                ->disabled($category->mailLocked());
        }

        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('notifications.settings.mail.heading'))
                    ->description(__('notifications.settings.mail.description'))
                    ->schema($toggles),
                Section::make(__('notifications.settings.messaging.heading'))
                    ->visible(fn (): bool => $this->showsOpenInbox())
                    ->schema([
                        Toggle::make('open_inbox')
                            ->label(__('notifications.settings.messaging.open_inbox'))
                            ->helperText(__('notifications.settings.messaging.open_inbox_help')),
                    ]),
            ]);
    }

    public function save(NotificationPreferences $preferences): void
    {
        $member = $this->getMember();
        $state = $this->form->getState();

        foreach (NotificationCategory::cases() as $category) {
            if ($category->mailLocked()) {
                continue;
            }

            $preferences->set($member, $category, (bool) data_get($state, 'mail.'.$category->value, $category->mailDefault()));
        }

        if ($this->showsOpenInbox() && $member->profile !== null) {
            $member->profile->forceFill(['open_inbox' => (bool) ($state['open_inbox'] ?? false)])->save();
            app(MessagingAccess::class)->forget();
        }

        $this->form->fill([
            'mail' => $preferences->all($member),
            'open_inbox' => (bool) $member->profile?->open_inbox,
        ]);

        Notification::make()->success()->title(__('notifications.settings.saved'))->send();
    }

    /**
     * Teachers (with a profile) choose whether every student of their institution may message them.
     */
    protected function showsOpenInbox(): bool
    {
        $member = $this->getMember();

        return $member->isTeacher() && $member->profile !== null;
    }
}

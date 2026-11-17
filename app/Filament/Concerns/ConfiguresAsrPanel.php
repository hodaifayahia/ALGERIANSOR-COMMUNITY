<?php

namespace App\Filament\Concerns;

use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Filament\Shared\Pages\Messaging\Messages;
use App\Filament\Shared\Pages\Notifications\NotificationCenter;
use App\Filament\Shared\Pages\Notifications\NotificationSettings;
use App\Filament\Shared\Pages\Privacy;
use App\Filament\Shared\Pages\Security;
use App\Filament\Support\AsrGlobalSearchProvider;
use App\Http\Middleware\AddRobotsTag;
use App\Http\Middleware\EnsureUserCanAccessPanel;
use App\Http\Middleware\ResolveCurrentInstitution;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Support\Help\HelpLinks;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Core wiring shared by the four ASR panels (admin, teacher, student, partner): id and path, discovery
 * (`App\Filament\<Panel>\{Resources,Pages,Widgets}` plus the shared pages), middleware, the auth
 * middleware chain (which resolves the institution view again on every Livewire update), the profile page,
 * database notifications, the user menu and global search.
 *
 * A new e-mail address entered on the profile page replaces the current one only once its owner opens the
 * signed link sent to it (Filament's e-mail change verification); the current address is told and can block it.
 *
 * There are no Filament login, registration, password reset or email verification pages: the single
 * sign-in is Fortify's `/login`, and guests are redirected to `route('login')` (bootstrap/app.php).
 * Visuals live in AppliesAsrBranding (B1).
 */
trait ConfiguresAsrPanel
{
    /**
     * @param  string  $id  Panel id, also its path and the `App\Filament\<Id>` namespace
     * @param  list<class-string>  $authMiddleware  Panel-specific checks run after Filament's Authenticate
     */
    protected function configureAsrPanel(Panel $panel, string $id, array $authMiddleware = []): Panel
    {
        $namespace = Str::studly($id);

        return $panel
            ->id($id)
            ->path($id)
            ->discoverResources(in: app_path("Filament/{$namespace}/Resources"), for: "App\\Filament\\{$namespace}\\Resources")
            ->discoverPages(in: app_path("Filament/{$namespace}/Pages"), for: "App\\Filament\\{$namespace}\\Pages")
            ->discoverWidgets(in: app_path("Filament/{$namespace}/Widgets"), for: "App\\Filament\\{$namespace}\\Widgets")
            ->discoverPages(in: app_path('Filament/Shared/Pages'), for: 'App\\Filament\\Shared\\Pages')
            ->widgets([
                AccountWidget::class,
            ])
            ->profile(EditProfile::class, isSimple: false)
            ->emailChangeVerification()
            ->userMenuItems([
                Action::make('security')
                    ->label(fn (): string => __('navigation.pages.security'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->url(fn (): string => Security::getUrl())
                    ->sort(1),
                Action::make('privacy')
                    ->label(fn (): string => __('navigation.pages.privacy'))
                    ->icon(Heroicon::OutlinedLockClosed)
                    ->url(fn (): string => Privacy::getUrl())
                    ->sort(2),
                Action::make('notifications')
                    ->label(fn (): string => __('navigation.pages.notifications'))
                    ->icon(Heroicon::OutlinedBell)
                    ->url(fn (): string => NotificationCenter::getUrl())
                    ->sort(3),
                Action::make('notificationSettings')
                    ->label(fn (): string => __('navigation.pages.notification_settings'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->url(fn (): string => NotificationSettings::getUrl())
                    ->sort(4),
                Action::make('help')
                    ->label(fn (): string => __('navigation.pages.help'))
                    ->icon(Heroicon::OutlinedQuestionMarkCircle)
                    ->url(fn (): string => HelpLinks::forUser(auth()->user()))
                    ->sort(5),
            ])
            ->databaseNotifications()
            ->databaseNotificationsPollingInterval('30s')
            ->globalSearch(AsrGlobalSearchProvider::class)
            ->globalSearchKeyBindings(['command+k', 'ctrl+k'])
            ->renderHook(PanelsRenderHook::USER_MENU_BEFORE, fn (): string => Messages::canAccess() ? Blade::render('@livewire(\App\Livewire\MessagesIndicator::class)') : '')
            ->middleware([
                // Outermost, so the guest redirects of the auth middleware are noindex too (Phase 3 §4.2).
                AddRobotsTag::class,
                SecurityHeaders::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                EnsureUserCanAccessPanel::class,
                Authenticate::class,
                ResolveCurrentInstitution::class,
                ...$authMiddleware,
            ], isPersistent: true);
    }
}

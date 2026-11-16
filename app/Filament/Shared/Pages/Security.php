<?php

namespace App\Filament\Shared\Pages;

use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;
use Livewire\Attributes\Locked;
use STS\FilamentImpersonate\Facades\Impersonation;

/**
 * Account security, reachable from the user menu of every panel (slug `security`, which
 * EnsureTwoFactorIsConfigured and the onboarding check rely on): two-factor authentication with Fortify's action
 * classes.
 *
 * Disabled → enable (current password) → pending: QR code (SVG) + setup key → confirm with a code from the app →
 * enabled: recovery codes (shown once, then on request after the password), regenerate, disable (password).
 * Two-factor authentication is mandatory for administrators (asr.security.admin_two_factor_required).
 */
class Security extends Page
{
    public const string STATE_DISABLED = 'disabled';

    public const string STATE_PENDING = 'pending';

    public const string STATE_ENABLED = 'enabled';

    protected static ?string $slug = 'security';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.shared.pages.security';

    /**
     * Recovery codes on screen: right after two-factor authentication is confirmed or the codes are regenerated,
     * or on request after a password check. Cleared once the member says they saved them.
     *
     * @var list<string>
     */
    #[Locked]
    public array $revealedRecoveryCodes = [];

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.security');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.security');
    }

    public function getSubheading(): string
    {
        return __('account.security.subheading');
    }

    public function enableTwoFactorAction(): Action
    {
        return Action::make('enableTwoFactor')
            ->label(__('account.security.two_factor.actions.enable'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->visible(fn (): bool => $this->twoFactorState() === self::STATE_DISABLED)
            ->modalHeading(__('account.security.two_factor.modals.enable.heading'))
            ->modalDescription(__('account.security.two_factor.modals.enable.description'))
            ->modalSubmitActionLabel(__('account.security.two_factor.actions.enable'))
            ->schema([$this->currentPasswordField()])
            ->rateLimit(5)
            ->action(function (EnableTwoFactorAuthentication $enableTwoFactor): void {
                $enableTwoFactor($this->member());

                $this->flashSuccess(__('account.security.two_factor.notifications.enabled'));
            });
    }

    public function confirmTwoFactorAction(): Action
    {
        return Action::make('confirmTwoFactor')
            ->label(__('account.security.two_factor.actions.confirm'))
            ->icon(Heroicon::OutlinedCheckBadge)
            ->visible(fn (): bool => $this->twoFactorState() === self::STATE_PENDING)
            ->modalHeading(__('account.security.two_factor.modals.confirm.heading'))
            ->modalDescription(__('account.security.two_factor.modals.confirm.description'))
            ->modalSubmitActionLabel(__('account.security.two_factor.actions.confirm'))
            ->schema([
                OneTimeCodeInput::make('code')
                    ->label(__('account.security.two_factor.fields.code'))
                    ->required()
                    ->autofocus(),
            ])
            ->rateLimit(10)
            ->action(function (array $data, Action $action, ConfirmTwoFactorAuthentication $confirmTwoFactor): void {
                $user = $this->member();

                try {
                    $confirmTwoFactor($user, (string) ($data['code'] ?? ''));
                } catch (ValidationException) {
                    throw ValidationException::withMessages([
                        "mountedActions.{$action->getNestingIndex()}.data.code" => __('account.security.two_factor.invalid_code'),
                    ]);
                }

                $this->revealedRecoveryCodes = $this->recoveryCodesOf($user);

                $this->flashSuccess(__('account.security.two_factor.notifications.confirmed'));
            });
    }

    public function cancelTwoFactorSetupAction(): Action
    {
        return Action::make('cancelTwoFactorSetup')
            ->label(__('account.security.two_factor.actions.cancel'))
            ->color('gray')
            ->visible(fn (): bool => $this->twoFactorState() === self::STATE_PENDING)
            ->requiresConfirmation()
            ->modalHeading(__('account.security.two_factor.modals.cancel.heading'))
            ->modalDescription(__('account.security.two_factor.modals.cancel.description'))
            ->modalSubmitActionLabel(__('account.security.two_factor.actions.cancel'))
            ->action(function (DisableTwoFactorAuthentication $disableTwoFactor): void {
                $disableTwoFactor($this->member());
                $this->revealedRecoveryCodes = [];

                $this->flashSuccess(__('account.security.two_factor.notifications.cancelled'));
            });
    }

    public function showRecoveryCodesAction(): Action
    {
        return Action::make('showRecoveryCodes')
            ->label(__('account.security.two_factor.actions.show_codes'))
            ->icon(Heroicon::OutlinedKey)
            ->color('gray')
            ->visible(fn (): bool => $this->twoFactorState() === self::STATE_ENABLED && $this->revealedRecoveryCodes === [])
            ->modalHeading(__('account.security.two_factor.modals.show_codes.heading'))
            ->modalDescription(__('account.security.two_factor.modals.show_codes.description'))
            ->modalSubmitActionLabel(__('account.security.two_factor.actions.show_codes'))
            ->schema([$this->currentPasswordField()])
            ->rateLimit(5)
            ->action(function (): void {
                $this->revealedRecoveryCodes = $this->recoveryCodesOf($this->member());
            });
    }

    public function regenerateRecoveryCodesAction(): Action
    {
        return Action::make('regenerateRecoveryCodes')
            ->label(__('account.security.two_factor.actions.regenerate'))
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('gray')
            ->visible(fn (): bool => $this->twoFactorState() === self::STATE_ENABLED)
            ->modalHeading(__('account.security.two_factor.modals.regenerate.heading'))
            ->modalDescription(__('account.security.two_factor.modals.regenerate.description'))
            ->modalSubmitActionLabel(__('account.security.two_factor.actions.regenerate'))
            ->schema([$this->currentPasswordField()])
            ->rateLimit(5)
            ->action(function (GenerateNewRecoveryCodes $generateRecoveryCodes): void {
                $user = $this->member();

                $generateRecoveryCodes($user);
                $this->revealedRecoveryCodes = $this->recoveryCodesOf($user);

                $this->flashSuccess(__('account.security.two_factor.notifications.regenerated'));
            });
    }

    public function hideRecoveryCodesAction(): Action
    {
        return Action::make('hideRecoveryCodes')
            ->label(__('account.security.two_factor.actions.hide_codes'))
            ->icon(Heroicon::OutlinedCheck)
            ->visible(fn (): bool => $this->revealedRecoveryCodes !== [])
            ->action(function (): void {
                $this->revealedRecoveryCodes = [];
            });
    }

    public function disableTwoFactorAction(): Action
    {
        return Action::make('disableTwoFactor')
            ->label(__('account.security.two_factor.actions.disable'))
            ->icon(Heroicon::OutlinedShieldExclamation)
            ->color('danger')
            ->visible(fn (): bool => $this->twoFactorState() === self::STATE_ENABLED)
            ->modalIcon(Heroicon::OutlinedShieldExclamation)
            ->modalHeading(__('account.security.two_factor.modals.disable.heading'))
            ->modalDescription(fn (): string => EnsureTwoFactorIsConfigured::isRequiredFor($this->member())
                ? __('account.security.two_factor.modals.disable.description').' '.__('account.security.two_factor.modals.disable.required_warning')
                : __('account.security.two_factor.modals.disable.description'))
            ->modalSubmitActionLabel(__('account.security.two_factor.actions.disable'))
            ->schema([$this->currentPasswordField()])
            ->rateLimit(5)
            ->action(function (DisableTwoFactorAuthentication $disableTwoFactor): void {
                $disableTwoFactor($this->member());
                $this->revealedRecoveryCodes = [];

                $this->flashSuccess(__('account.security.two_factor.notifications.disabled'));
            });
    }

    /**
     * `disabled` (no secret), `pending` (secret not confirmed yet) or `enabled` (confirmed).
     */
    protected function twoFactorState(): string
    {
        $user = $this->member();

        if (blank($user->two_factor_secret)) {
            return self::STATE_DISABLED;
        }

        return EnsureTwoFactorIsConfigured::hasConfirmedTwoFactor($user) ? self::STATE_ENABLED : self::STATE_PENDING;
    }

    /**
     * The QR code and the setup key of a pending setup are never shown to an administrator signed in as the
     * member (impersonation): they could scan the secret and keep it.
     *
     * @return array{state: string, isRequired: bool, qrCodeSvg: string|null, setupKey: string|null, recoveryCodes: list<string>}
     */
    protected function getViewData(): array
    {
        $user = $this->member();
        $state = $this->twoFactorState();
        $revealsSecret = $state === self::STATE_PENDING && ! Impersonation::isImpersonating();

        return [
            'state' => $state,
            'isRequired' => EnsureTwoFactorIsConfigured::isRequiredFor($user),
            'qrCodeSvg' => $revealsSecret ? $user->twoFactorQrCodeSvg() : null,
            'setupKey' => $revealsSecret ? $this->setupKeyOf($user) : null,
            'recoveryCodes' => $this->revealedRecoveryCodes,
        ];
    }

    protected function member(): User
    {
        $user = Filament::auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }

    protected function currentPasswordField(): TextInput
    {
        return TextInput::make('password')
            ->label(__('account.security.two_factor.fields.password'))
            ->password()
            ->revealable()
            ->required()
            ->currentPassword()
            ->autocomplete('current-password');
    }

    /**
     * The secret in groups of four characters, for typing it into an authenticator app.
     */
    protected function setupKeyOf(User $user): string
    {
        $secret = (string) Fortify::currentEncrypter()->decrypt($user->two_factor_secret);

        return trim(chunk_split($secret, 4, ' '));
    }

    /**
     * @return list<string>
     */
    protected function recoveryCodesOf(User $user): array
    {
        if (blank($user->two_factor_recovery_codes)) {
            return [];
        }

        return array_values(array_filter((array) $user->recoveryCodes(), 'is_string'));
    }

    protected function flashSuccess(string $title): void
    {
        Notification::make()
            ->title($title)
            ->success()
            ->send();
    }
}

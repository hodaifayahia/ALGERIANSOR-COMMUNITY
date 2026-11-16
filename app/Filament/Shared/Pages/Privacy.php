<?php

namespace App\Filament\Shared\Pages;

use App\Actions\Account\AccountDeletionRefused;
use App\Actions\Account\DeleteAccount;
use App\Actions\Account\ExportPersonalData;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Inertia\Inertia;
use LogicException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Personal data (Law 18-07), reachable from the user menu of every panel: the consents the member
 * gave (and a way to give them when none, or only an older version, is recorded), a JSON download of their data (ExportPersonalData) and the deletion of their account
 * (DeleteAccount: password and typed e-mail confirmation, refused for the last active administrator).
 */
class Privacy extends Page
{
    protected static ?string $slug = 'privacy';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.shared.pages.privacy';

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.privacy');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.privacy');
    }

    public function getHeading(): string
    {
        return __('privacy.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('privacy.subheading');
    }

    /**
     * Explicit consent for members who have none (accounts created by an administrator, which never went through
     * the registration form) or who accepted an older version of the documents.
     */
    public function acceptConsentsAction(): Action
    {
        return Action::make('acceptConsents')
            ->label(__('privacy.consents.accept.action'))
            ->icon(Heroicon::OutlinedDocumentCheck)
            ->visible(fn (): bool => $this->getMember()->needsConsent())
            ->modalIcon(Heroicon::OutlinedDocumentCheck)
            ->modalHeading(__('privacy.consents.accept.modal_heading'))
            ->modalDescription(__('privacy.consents.accept.modal_description'))
            ->modalSubmitActionLabel(__('privacy.consents.accept.action'))
            ->schema(static::consentComponents())
            ->action(function (): void {
                $this->getMember()->recordConsent();

                Notification::make()
                    ->success()
                    ->title(__('privacy.consents.accept.done'))
                    ->send();
            });
    }

    /**
     * The two consent checkboxes (privacy policy and terms of use, each linking to the public document), shared with
     * the onboarding wizard. Both must be ticked.
     *
     * @return list<Checkbox>
     */
    public static function consentComponents(): array
    {
        $link = static fn (string $route, string $textKey): string => '<a href="'.e(route($route)).'" target="_blank" rel="noopener" class="font-semibold text-primary-700 underline dark:text-primary-300">'.e(__($textKey)).'</a>';

        return [
            Checkbox::make('privacy_consent')
                ->label(new HtmlString(__('privacy.consents.accept.privacy_label', ['link' => $link('privacy', 'privacy.consents.accept.privacy_link')])))
                ->accepted()
                ->validationMessages(['accepted' => __('privacy.consents.accept.required')])
                ->dehydrated(false),
            Checkbox::make('terms')
                ->label(new HtmlString(__('privacy.consents.accept.terms_label', ['link' => $link('terms', 'privacy.consents.accept.terms_link')])))
                ->accepted()
                ->validationMessages(['accepted' => __('privacy.consents.accept.required')])
                ->dehydrated(false),
        ];
    }

    public function downloadDataAction(): Action
    {
        return Action::make('downloadData')
            ->label(__('privacy.export.action'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->rateLimit(5)
            ->action(function (ExportPersonalData $exportPersonalData): StreamedResponse {
                $payload = $exportPersonalData->handle($this->getMember());

                return response()->streamDownload(
                    function () use ($payload): void {
                        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                    },
                    'asr-personal-data-'.now()->format('Y-m-d').'.json',
                    ['Content-Type' => 'application/json; charset=UTF-8'],
                );
            });
    }

    public function deleteAccountAction(): Action
    {
        return Action::make('deleteAccount')
            ->label(__('privacy.delete.action'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->disabled(fn (DeleteAccount $deleteAccount): bool => $deleteAccount->isLastActiveAdministrator($this->getMember()))
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedExclamationTriangle)
            ->modalHeading(__('privacy.delete.modal.heading'))
            ->modalDescription(__('privacy.delete.modal.description', ['days' => $this->getRetentionDays()]))
            ->modalSubmitActionLabel(__('privacy.delete.modal.confirm'))
            ->schema([
                TextInput::make('password')
                    ->label(__('privacy.delete.modal.password'))
                    ->password()
                    ->revealable(filament()->arePasswordsRevealable())
                    ->required()
                    ->currentPassword(guard: Filament::getAuthGuard())
                    ->autocomplete('current-password'),
                TextInput::make('confirmation')
                    ->label(__('privacy.delete.modal.confirmation', ['email' => $this->getMember()->email]))
                    ->required()
                    ->autocomplete('off')
                    ->extraInputAttributes(['dir' => 'ltr', 'spellcheck' => 'false'])
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! is_string($value) || mb_strtolower(trim($value)) !== mb_strtolower($this->getMember()->email)) {
                            $fail(__('privacy.delete.modal.confirmation_mismatch'));
                        }
                    }),
            ])
            ->rateLimit(5)
            ->action(function (DeleteAccount $deleteAccount): void {
                try {
                    $deleteAccount->handle($this->getMember());
                } catch (AccountDeletionRefused $exception) {
                    Notification::make()
                        ->danger()
                        ->title(__('privacy.delete.last_admin.title'))
                        ->body($exception->getMessage())
                        ->send();

                    return;
                }

                $guard = Filament::auth();

                if ($guard instanceof StatefulGuard) {
                    $guard->logout();
                }

                session()->invalidate();
                session()->regenerateToken();
                Inertia::clearHistory();
                session()->flash('success', __('privacy.delete.done'));

                $this->redirect(route('login'));
            });
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $member = $this->getMember();

        return [
            'member' => $member,
            'consentVersion' => $member->consent_version,
            'currentConsentVersion' => (string) config('asr.privacy.consent_version'),
            'isLastActiveAdministrator' => app(DeleteAccount::class)->isLastActiveAdministrator($member),
            'retentionDays' => $this->getRetentionDays(),
            'profileUrl' => EditProfile::getUrl(),
        ];
    }

    protected function getRetentionDays(): int
    {
        return max(0, (int) config('asr.privacy.account_purge_after_days'));
    }

    protected function getMember(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('The privacy page needs a signed-in member.');
        }

        return $user;
    }
}

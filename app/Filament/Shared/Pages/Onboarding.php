<?php

namespace App\Filament\Shared\Pages;

use App\Enums\Role;
use App\Enums\SpaceAccess;
use App\Filament\Shared\Pages\Auth\Concerns\InteractsWithProfileForm;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Http\Middleware\EnsureTwoFactorIsConfigured;
use App\Models\Space;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Checkbox;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * First-login onboarding of teachers and students (EnsureOnboardingIsComplete sends them here until
 * `onboarded_at` is set). A focused four-step wizard in the simple layout:
 *
 * 1. profile photo (optional), 2. interests (1 to `asr.registration.max_causes` causes),
 * 3. up to three open spaces of the member's institution, read-only (ADR P4-P), 4. role-aware "first action" cards.
 *
 * Finishing saves the photo and the causes, sets `onboarded_at` and opens the chosen destination.
 * Skipping also sets `onboarded_at` without saving anything else: the member chose to do it later, and
 * the profile page offers the same fields at any time. A member without a consent to the current documents
 * (an account created by an administrator) accepts them in the last step and cannot skip. Members who already finished are sent to their hub.
 *
 * @property-read Schema $form
 */
class Onboarding extends Page
{
    use InteractsWithProfileForm;

    /**
     * The panels that run the onboarding.
     */
    public const array PANELS = ['teacher', 'student'];

    /**
     * Where the "first action" cards may lead once the wizard is finished.
     */
    public const array DESTINATIONS = ['dashboard', 'profile', 'security', 'programme'];

    protected static ?string $slug = 'onboarding';

    protected static bool $shouldRegisterNavigation = false;

    protected static string $layout = 'filament-panels::components.layout.simple';

    protected string $view = 'filament.shared.pages.onboarding';

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return in_array(Filament::getCurrentPanel()?->getId(), self::PANELS, true)
            && $user instanceof User
            && in_array($user->primaryRole(), [Role::Teacher, Role::Student], true);
    }

    public static function getNavigationLabel(): string
    {
        return __('onboarding.title');
    }

    public function getTitle(): string
    {
        return __('onboarding.title');
    }

    public function getHeading(): string
    {
        return __('onboarding.welcome.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('onboarding.welcome.description');
    }

    /**
     * Used by the simple page header (brand logo above the heading).
     */
    public function hasLogo(): bool
    {
        return true;
    }

    public function mount(): void
    {
        $member = $this->getMember();

        if (! $member->needsOnboarding()) {
            $this->redirect($this->getDestinationUrl('dashboard'));

            return;
        }

        $this->form->fill([
            'causes' => $this->getCauseState($member),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model($this->getMember())
            ->operation('edit')
            ->statePath('data')
            ->components([
                Wizard::make([
                    $this->getPhotoStep(),
                    $this->getInterestsStep(),
                    $this->getSpacesStep(),
                    $this->getFirstActionStep(),
                ])
                    ->key('onboarding-wizard')
                    ->label(__('onboarding.wizard_label'))
                    ->contained(false)
                    ->nextAction(fn (Action $action): Action => $action->label(__('onboarding.actions.next')))
                    ->previousAction(fn (Action $action): Action => $action->label(__('onboarding.actions.previous')))
                    ->submitAction(
                        Action::make('finish')
                            ->label(__('onboarding.actions.finish'))
                            ->icon(Heroicon::OutlinedCheck)
                            ->action('finish'),
                    )
                    ->alpineSubmitHandler('$wire.finish()'),
            ]);
    }

    /**
     * Save the wizard and leave for the chosen destination (one of DESTINATIONS, else the hub).
     */
    public function finish(string $destination = 'dashboard'): void
    {
        $member = $this->getMember();

        if (! $member->needsOnboarding()) {
            $this->redirect($this->getDestinationUrl('dashboard'));

            return;
        }

        $data = $this->form->getState();

        $this->form->model($member)->saveRelationships();

        DB::transaction(function () use ($member, $data): void {
            $this->syncCauses($member, (array) ($data['causes'] ?? []));

            if ($member->needsConsent()) {
                $member->recordConsent();
            }

            $member->forceFill(['onboarded_at' => now()])->save();
        });

        Notification::make()
            ->success()
            ->title(__('onboarding.notifications.finished.title'))
            ->body(__('onboarding.notifications.finished.body'))
            ->send();

        $this->redirect($this->getDestinationUrl($destination));
    }

    public function skipAction(): Action
    {
        return Action::make('skip')
            ->label(__('onboarding.actions.skip.label'))
            ->color('gray')
            ->link()
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedClock)
            ->modalIconColor('gray')
            ->modalHeading(__('onboarding.actions.skip.modal.heading'))
            ->modalDescription(__('onboarding.actions.skip.modal.description'))
            ->modalSubmitActionLabel(__('onboarding.actions.skip.modal.confirm'))
            ->modalCancelActionLabel(__('onboarding.actions.skip.modal.cancel'))
            ->hidden(fn (): bool => $this->getMember()->needsConsent())
            ->action(function (): void {
                $member = $this->getMember();

                if ($member->needsConsent()) {
                    return;
                }

                if ($member->onboarded_at === null) {
                    $member->forceFill(['onboarded_at' => now()])->save();
                }

                Notification::make()
                    ->info()
                    ->title(__('onboarding.notifications.skipped.title'))
                    ->body(__('onboarding.notifications.skipped.body'))
                    ->send();

                $this->redirect($this->getDestinationUrl('dashboard'));
            });
    }

    protected function getPhotoStep(): Step
    {
        return Step::make(__('onboarding.steps.photo.label'))
            ->key('photo')
            ->description(__('onboarding.steps.photo.description'))
            ->icon(Heroicon::OutlinedCamera)
            ->schema([
                View::make('filament.shared.onboarding.step-intro')
                    ->viewData([
                        'heading' => __('onboarding.steps.photo.heading'),
                        'text' => __('onboarding.steps.photo.text'),
                    ]),
                $this->getAvatarFormComponent()
                    ->hiddenLabel()
                    ->alignCenter(),
                View::make('filament.shared.onboarding.photo-note'),
            ]);
    }

    protected function getInterestsStep(): Step
    {
        $maxCauses = (int) config('asr.registration.max_causes');

        return Step::make(__('onboarding.steps.interests.label'))
            ->key('interests')
            ->description(__('onboarding.steps.interests.description', ['max' => $maxCauses]))
            ->icon(Heroicon::OutlinedHeart)
            ->schema([
                View::make('filament.shared.onboarding.step-intro')
                    ->viewData([
                        'heading' => __('onboarding.steps.interests.heading'),
                        'text' => __('onboarding.steps.interests.text', ['max' => $maxCauses]),
                    ]),
                $this->getCausesFormComponent()
                    ->hiddenLabel()
                    ->required()
                    ->minItems(1)
                    ->validationMessages([
                        'required' => __('onboarding.validation.causes_required'),
                        'min' => __('onboarding.validation.causes_required'),
                        'max' => __('profile.validation.causes_max', ['max' => $maxCauses]),
                    ]),
            ]);
    }

    protected function getSpacesStep(): Step
    {
        return Step::make(__('onboarding.steps.spaces.label'))
            ->key('spaces')
            ->description(__('onboarding.steps.spaces.description'))
            ->icon(Heroicon::OutlinedUserGroup)
            ->schema([
                View::make('filament.shared.onboarding.spaces-step')
                    ->viewData(function (): array {
                        $member = $this->getMember();

                        return [
                            'spaces' => app(CommunityAccess::class)->canParticipate($member)
                                ? Space::query()
                                    ->visibleTo($member)
                                    ->where('access', SpaceAccess::Open->value)
                                    ->with('media')
                                    ->withCount('activeMemberships')
                                    ->orderByDesc('active_memberships_count')
                                    ->ordered()
                                    ->limit(3)
                                    ->get()
                                : new EloquentCollection,
                            'isTeacher' => $member->isTeacher(),
                        ];
                    }),
            ]);
    }

    protected function getFirstActionStep(): Step
    {
        return Step::make(__('onboarding.steps.first_action.label'))
            ->key('first-action')
            ->description(__('onboarding.steps.first_action.description'))
            ->icon(Heroicon::OutlinedRocketLaunch)
            ->schema([
                View::make('filament.shared.onboarding.first-action-step')
                    ->viewData(fn (): array => [
                        'firstActions' => $this->getFirstActions(),
                    ]),
                ...array_map(
                    fn (Checkbox $checkbox): Checkbox => $checkbox->visible(fn (): bool => $this->getMember()->needsConsent()),
                    Privacy::consentComponents(),
                ),
            ]);
    }

    /**
     * Role-aware next steps that exist today. Each one finishes the wizard, then opens its destination.
     *
     * @return list<array{destination: string, icon: Heroicon, title: string, description: string, cta: string, done: bool}>
     */
    protected function getFirstActions(): array
    {
        $member = $this->getMember();
        $role = $member->isTeacher() ? 'teacher' : 'student';

        return [
            [
                'destination' => 'profile',
                'icon' => Heroicon::OutlinedIdentification,
                'title' => __("onboarding.first_actions.profile.{$role}.title"),
                'description' => __("onboarding.first_actions.profile.{$role}.description"),
                'cta' => __('onboarding.first_actions.profile.cta'),
                'done' => false,
            ],
            [
                'destination' => 'security',
                'icon' => Heroicon::OutlinedShieldCheck,
                'title' => __('onboarding.first_actions.security.title'),
                'description' => __('onboarding.first_actions.security.description'),
                'cta' => __('onboarding.first_actions.security.cta'),
                'done' => EnsureTwoFactorIsConfigured::hasConfirmedTwoFactor($member),
            ],
            [
                'destination' => 'programme',
                'icon' => Heroicon::OutlinedSparkles,
                'title' => __('onboarding.first_actions.programme.title'),
                'description' => __("onboarding.first_actions.programme.{$role}.description"),
                'cta' => __('onboarding.first_actions.programme.cta'),
                'done' => false,
            ],
        ];
    }

    /**
     * @return array{member: User}
     */
    protected function getViewData(): array
    {
        return [
            'member' => $this->getMember(),
        ];
    }

    protected function getDestinationUrl(string $destination): string
    {
        $panelId = Filament::getCurrentOrDefaultPanel()->getId();
        $dashboardUrl = Filament::getPanel($panelId)?->getUrl() ?? url('/');

        return match (in_array($destination, self::DESTINATIONS, true) ? $destination : 'dashboard') {
            'profile' => EditProfile::getUrl(panel: $panelId),
            'security' => Security::getUrl(panel: $panelId),
            'programme' => $dashboardUrl.'#programme',
            default => $dashboardUrl,
        };
    }

    protected function getMember(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('The onboarding needs a signed-in member.');
        }

        return $user;
    }
}

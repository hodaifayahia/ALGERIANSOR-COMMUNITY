<?php

namespace App\Filament\Shared\Pages\Volunteering;

use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Models\Initiative;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Campus\CampusParticipation;
use App\Support\Volunteering\InitiativeService;
use App\Support\Volunteering\VolunteerHoursService;
use App\Support\Volunteering\VolunteeringException;
use Carbon\CarbonImmutable;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

/**
 * One volunteering initiative (Phases 5-6 contract §8.1): causes, sessions, slots, sign-up / withdrawal and the
 * member's hours (log, delete while pending), in the student and teacher panels. Bound by UUID through the scoped
 * query, 404 unless the member can view it; every request re-resolves it and every action authorises again.
 */
class ViewInitiative extends Page
{
    use CampusPage;

    protected static ?string $slug = 'volunteering/{initiative}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.volunteering.view-initiative';

    #[Locked]
    public string $initiativeUuid = '';

    private ?Initiative $resolvedInitiative = null;

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && static::inPanel('student', 'teacher')
            && CampusParticipation::isParticipant($user, 'initiatives');
    }

    public static function getRelativeRouteName(Panel $panel): string
    {
        return 'volunteering.view';
    }

    public function mount(Initiative $initiative): void
    {
        abort_unless(static::canAccess(), 403);
        abort_unless($this->getMember()->can('view', $initiative), 404);

        $this->initiativeUuid = $initiative->uuid;
        $this->resolvedInitiative = $initiative;
    }

    public function getTitle(): string|Htmlable
    {
        return $this->getInitiative()->title;
    }

    public function getInitiative(): Initiative
    {
        if ($this->resolvedInitiative === null) {
            $initiative = Initiative::query()->where('uuid', $this->initiativeUuid)->first();
            abort_unless($initiative !== null && $this->getMember()->can('view', $initiative), 404);
            $this->resolvedInitiative = $initiative;
        }

        return $this->resolvedInitiative;
    }

    /**
     * The member's hours on this initiative, newest first.
     *
     * @return Collection<int, VolunteerHour>
     */
    public function myHours(): Collection
    {
        return VolunteerHour::query()
            ->with('session')
            ->where('initiative_id', $this->getInitiative()->getKey())
            ->where('user_id', $this->getMember()->getKey())
            ->orderByDesc('worked_on')
            ->orderByDesc('id')
            ->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('signUp')
                ->label(__('volunteering.actions.sign_up'))
                ->icon(Heroicon::OutlinedHandRaised)
                ->visible(fn (): bool => $this->getMember()->can('signUp', $this->getInitiative()))
                ->requiresConfirmation()
                ->modalDescription(__('volunteering.actions.sign_up_description'))
                ->action(fn (): bool => $this->attempt(
                    fn (User $member): mixed => app(InitiativeService::class)->signUp($member, $this->freshInitiative()),
                    'volunteering.toasts.signed_up',
                )),
            $this->logHoursAction(),
            Action::make('withdraw')
                ->label(__('volunteering.actions.withdraw'))
                ->icon(Heroicon::OutlinedArrowRightStartOnRectangle)
                ->color('gray')
                ->visible(fn (): bool => $this->getMember()->can('withdraw', $this->getInitiative()))
                ->requiresConfirmation()
                ->modalDescription(__('volunteering.actions.withdraw_description'))
                ->action(fn (): bool => $this->attempt(
                    function (User $member): void {
                        app(InitiativeService::class)->withdraw($member, $this->freshInitiative());
                    },
                    'volunteering.toasts.withdrew',
                )),
            Action::make('manage')
                ->label(__('volunteering.actions.manage'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->visible(fn (): bool => static::inPanel('teacher') && $this->getMember()->can('update', $this->getInitiative()))
                ->url(fn (): string => InitiativeResource::getUrl('edit', ['record' => $this->getInitiative()])),
        ];
    }

    protected function logHoursAction(): Action
    {
        return Action::make('logHours')
            ->label(__('volunteering.actions.log_hours'))
            ->icon(Heroicon::OutlinedClock)
            ->color('success')
            ->visible(fn (): bool => $this->getMember()->can('logHours', $this->getInitiative()))
            ->modalHeading(__('volunteering.actions.log_hours'))
            ->schema(fn (): array => [
                DatePicker::make('worked_on')
                    ->label(__('models.attributes.worked_on'))
                    ->required()
                    ->native(false)
                    ->default(now()->toDateString())
                    ->minDate($this->getInitiative()->starts_on)
                    ->maxDate($this->lastLoggableDay()),
                TextInput::make('hours')
                    ->label(__('models.attributes.hours'))
                    ->helperText(__('volunteering.fields.hours_help', ['max' => (int) config('asr.volunteering.max_hours_per_entry', 12)]))
                    ->required()
                    ->numeric()
                    ->minValue(0.25)
                    ->maxValue((float) config('asr.volunteering.max_hours_per_entry', 12))
                    ->step(0.25),
                Select::make('initiative_session_id')
                    ->label(__('models.attributes.session'))
                    ->placeholder(__('volunteering.fields.no_session'))
                    ->native(false)
                    ->options(fn (): array => $this->getInitiative()->sessions()->get()
                        ->mapWithKeys(fn ($session): array => [(int) $session->id => ($session->title ?? __('models.initiative_session.singular')).' — '.$session->starts_at->isoFormat('LLL')])
                        ->all()),
                Textarea::make('description')
                    ->label(__('models.attributes.description'))
                    ->helperText(__('volunteering.fields.description_help'))
                    ->required()
                    ->maxLength((int) config('asr.volunteering.description_max', 1000))
                    ->rows(3),
            ])
            ->action(fn (array $data): bool => $this->attempt(
                fn (User $member): mixed => app(VolunteerHoursService::class)->log($member, $this->freshInitiative(), $data),
                'volunteering.toasts.hours_logged',
            ));
    }

    /**
     * Deletes one of the member's pending entries; the UUID argument is never trusted (re-resolved and authorised).
     */
    public function deleteHourAction(): Action
    {
        return Action::make('deleteHour')
            ->label(__('volunteering.actions.delete_hour'))
            ->icon(Heroicon::OutlinedTrash)
            ->iconButton()
            ->color('danger')
            ->size('sm')
            ->requiresConfirmation()
            ->modalDescription(__('volunteering.actions.delete_hour_description'))
            ->action(function (array $arguments): void {
                $hour = VolunteerHour::query()
                    ->where('uuid', (string) ($arguments['hour'] ?? ''))
                    ->where('initiative_id', $this->getInitiative()->getKey())
                    ->first();

                if ($hour === null) {
                    $this->refuse(__('volunteering.errors.not_allowed'));

                    return;
                }

                $this->attempt(
                    function (User $member) use ($hour): void {
                        app(VolunteerHoursService::class)->delete($member, $hour);
                    },
                    'volunteering.toasts.hour_deleted',
                );
            });
    }

    /**
     * Runs a service write and reports its outcome; business refusals become a danger notification.
     *
     * @param  Closure(User): mixed  $write
     */
    protected function attempt(Closure $write, string $successKey): bool
    {
        try {
            $write($this->getMember());
        } catch (VolunteeringException|AuthorizationException $exception) {
            $this->refuse($exception->getMessage());

            return false;
        } catch (ValidationException $exception) {
            $this->refuse((string) collect($exception->errors())->flatten()->first());

            return false;
        }

        $this->resolvedInitiative = null;
        Notification::make()->success()->title(__($successKey))->send();

        return true;
    }

    protected function refuse(string $message): void
    {
        Notification::make()->danger()->title($message)->send();
    }

    /**
     * The initiative reloaded before a write (slots, status and volunteers may have changed).
     */
    private function freshInitiative(): Initiative
    {
        $this->resolvedInitiative = null;

        return $this->getInitiative();
    }

    private function lastLoggableDay(): CarbonImmutable
    {
        $today = CarbonImmutable::today();
        $endsOn = $this->getInitiative()->ends_on;

        return $endsOn !== null && $endsOn->lessThan($today) ? CarbonImmutable::parse($endsOn) : $today;
    }
}

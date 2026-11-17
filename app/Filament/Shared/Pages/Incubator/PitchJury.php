<?php

namespace App\Filament\Shared\Pages\Incubator;

use App\Enums\PitchCriterion;
use App\Filament\Navigation\NavigationGroup;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Filament\Shared\Pages\Incubator\Concerns\RunsIncubatorWrites;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Policies\MfiJourneyPolicy;
use App\Support\Campus\CampusParticipation;
use App\Support\Incubator\PitchDayService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\ToggleButtons;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Pitch juries (Phase 7 contract §8.1): the pitch days a teacher or administrator sits on (scoring first) and, for the
 * selected day (`?day=<uuid>`), its entries with the 1–5 pitch rubric and a comment, plus the juror's own saved total,
 * in the teacher and admin panels. The day and entry are re-resolved on every request; the service authorises.
 */
class PitchJury extends Page
{
    use CampusPage;
    use RunsIncubatorWrites;

    protected static ?string $slug = 'pitch-jury';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 14;

    protected string $view = 'filament.incubator.pitch-jury';

    #[Url]
    public string $day = '';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        if ($user === null || ! $user->isActive() || ! CampusParticipation::featureOn(MfiJourneyPolicy::FEATURE)) {
            return false;
        }

        if (! static::inPanel('teacher') && ! static::isAdminPanelMember($user)) {
            return false;
        }

        return app(PitchDayService::class)->juryDaysOf($user)->exists();
    }

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return static::inPanel('admin') ? NavigationGroup::Projects : null;
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.pitch_jury');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.pitch_jury');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        if ($this->day === '' || $this->selectedDay() === null) {
            $this->day = (string) $this->days()->first()?->uuid;
        }
    }

    /**
     * @return Collection<int, PitchDay>
     */
    public function days(): Collection
    {
        return app(PitchDayService::class)->juryDaysOf($this->getMember())->withCount('entries')->get();
    }

    public function selectedDay(): ?PitchDay
    {
        if ($this->day === '') {
            return null;
        }

        return app(PitchDayService::class)->juryDaysOf($this->getMember())->where('uuid', $this->day)->first();
    }

    public function selectDay(string $uuid): void
    {
        $this->day = $uuid;

        if ($this->selectedDay() === null) {
            $this->day = '';
        }
    }

    /**
     * Entries of the selected day with the journey, its latest canvas and the juror's own score.
     *
     * @return Collection<int, PitchEntry>
     */
    public function entries(): Collection
    {
        $day = $this->selectedDay();

        if ($day === null) {
            return new Collection;
        }

        return $day->entries()
            ->with([
                'journey' => fn ($query) => $query->withoutGlobalScopes()->with('latestCanvas'),
                'scores' => fn ($query) => $query->where('juror_id', $this->getMember()->getKey()),
            ])
            ->get();
    }

    protected function forgetResolved(): void {}

    public function scoreEntryAction(): Action
    {
        return Action::make('scoreEntry')
            ->label(__('incubator.actions.score'))
            ->icon(Heroicon::OutlinedStar)
            ->size('sm')
            ->modalHeading(fn (array $arguments): string => __('incubator.actions.score_heading', [
                'venture' => (string) $this->resolveEntry($arguments)?->journey?->venture_name,
            ]))
            ->fillForm(function (array $arguments): array {
                $score = $this->ownScore($this->resolveEntry($arguments));

                return $score === null ? [] : [...$score->scores, 'comment' => $score->comment];
            })
            ->schema(fn (): array => [
                ...array_map(
                    fn (PitchCriterion $criterion): ToggleButtons => ToggleButtons::make($criterion->value)
                        ->label($criterion->getLabel())
                        ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'])
                        ->inline()
                        ->required(),
                    PitchCriterion::cases(),
                ),
                Textarea::make('comment')
                    ->label(__('incubator.fields.comment'))
                    ->rows(3)
                    ->maxLength(1000),
            ])
            ->action(function (array $data, array $arguments): void {
                $entry = $this->resolveEntry($arguments);

                if ($entry === null) {
                    $this->refuse(__('incubator.errors.not_allowed'));

                    return;
                }

                $scores = [];

                foreach (PitchCriterion::cases() as $criterion) {
                    $scores[$criterion->value] = (int) ($data[$criterion->value] ?? 0);
                }

                $this->attempt(
                    fn (): mixed => app(PitchDayService::class)->score($this->getMember(), $entry, $scores, $data['comment'] ?? null),
                    'incubator.toasts.scored',
                );
            });
    }

    public function ownScore(?PitchEntry $entry): ?PitchScore
    {
        if ($entry === null) {
            return null;
        }

        return $entry->relationLoaded('scores')
            ? $entry->scores->first()
            : $entry->scores()->where('juror_id', $this->getMember()->getKey())->first();
    }

    /**
     * The entry argument is never trusted: it must belong to a pitch day the member sits on.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function resolveEntry(array $arguments): ?PitchEntry
    {
        $entry = PitchEntry::query()->where('uuid', (string) ($arguments['entry'] ?? ''))->with('journey')->first();

        if ($entry === null || ! app(PitchDayService::class)->juryDaysOf($this->getMember())->whereKey($entry->pitch_day_id)->exists()) {
            return null;
        }

        return $entry;
    }
}

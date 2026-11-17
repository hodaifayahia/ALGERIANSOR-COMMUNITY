<?php

namespace App\Filament\Admin\Resources\PitchDays\RelationManagers;

use App\Enums\MfiStage;
use App\Models\MfiJourney;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\User;
use App\Support\Incubator\IncubatorException;
use App\Support\Incubator\PitchDayService;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The entries of a pitch day (Phase 7 contract §8.2): journeys of the institution at stage ≥ pitch, added and removed
 * through PitchDayService; ranked first once the day is closed (average, rank, winner, scores count).
 */
class EntriesRelationManager extends RelationManager
{
    protected static string $relationship = 'entries';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedRocketLaunch;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('incubator.sections.entries');
    }

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->can('view', $ownerRecord);
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('journey.student')->withCount('scores'))
            ->columns([
                TextColumn::make('journey.venture_name')
                    ->label(__('models.attributes.venture_name'))
                    ->description(fn (PitchEntry $record): ?string => $record->journey?->student?->display_name),
                TextColumn::make('journey.stage')
                    ->label(__('models.attributes.stage'))
                    ->badge(),
                TextColumn::make('scores_count')->visibleFrom('md')
                    ->label(__('incubator.fields.scores_count'))
                    ->numeric(),
                TextColumn::make('average_score')->visibleFrom('md')
                    ->label(__('models.attributes.average_score'))
                    ->placeholder('—'),
                TextColumn::make('rank')
                    ->label(__('models.attributes.rank'))
                    ->placeholder('—'),
                IconColumn::make('is_winner')
                    ->label(__('models.attributes.is_winner'))
                    ->boolean(),
            ])
            ->headerActions([
                Action::make('addEntry')
                    ->label(__('incubator.actions.add_entry'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->visible(fn (): bool => (bool) auth()->user()?->can('manageEntries', $this->day()))
                    ->schema([
                        Select::make('mfi_journey_id')
                            ->label(__('models.mfi_journey.singular'))
                            ->helperText(__('incubator.fields.entry_help'))
                            ->required()
                            ->searchable()
                            ->options(fn (): array => $this->candidates()
                                ->orderBy('venture_name')
                                ->limit(300)
                                ->pluck('venture_name', 'id')
                                ->map(fn (?string $name): string => (string) $name)
                                ->all()),
                    ])
                    ->action(function (array $data): void {
                        $journey = $this->candidates()->whereKey((int) ($data['mfi_journey_id'] ?? 0))->first();

                        $this->run(function (User $actor) use ($journey): void {
                            if ($journey === null) {
                                throw new IncubatorException(__('incubator.errors.invalid_entry'));
                            }

                            app(PitchDayService::class)->addEntry($actor, $this->day(), $journey);
                        }, 'incubator.toasts.entry_added');
                    }),
            ])
            ->recordActions([
                Action::make('removeEntry')
                    ->label(__('incubator.actions.remove'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('manageEntries', $this->day()))
                    ->requiresConfirmation()
                    ->action(fn (PitchEntry $record) => $this->run(
                        fn (User $actor) => app(PitchDayService::class)->removeEntry($actor, $record),
                        'incubator.toasts.entry_removed',
                    )),
            ])
            ->emptyStateIcon(Heroicon::OutlinedRocketLaunch)
            ->emptyStateHeading(__('incubator.empty_entries'));
    }

    /**
     * Journeys of the pitch day's institution at stage pitch or launch that are not entered yet.
     *
     * @return Builder<MfiJourney>
     */
    private function candidates(): Builder
    {
        $day = $this->day();

        return MfiJourney::withoutInstitutionScope()
            ->where('institution_id', $day->institution_id)
            ->whereIn('stage', [MfiStage::Pitch->value, MfiStage::Launch->value])
            ->whereNotIn('id', PitchEntry::query()->select('mfi_journey_id')->where('pitch_day_id', $day->getKey()));
    }

    /**
     * @param  Closure(User): mixed  $write
     */
    private function run(Closure $write, string $successKey): void
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return;
        }

        try {
            $write($actor);
        } catch (IncubatorException|AuthorizationException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();

            return;
        }

        Notification::make()->success()->title(__($successKey))->send();
    }

    private function day(): PitchDay
    {
        $day = $this->getOwnerRecord();

        assert($day instanceof PitchDay);

        return $day;
    }
}

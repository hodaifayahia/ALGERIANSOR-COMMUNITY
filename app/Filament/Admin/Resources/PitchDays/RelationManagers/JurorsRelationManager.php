<?php

namespace App\Filament\Admin\Resources\PitchDays\RelationManagers;

use App\Enums\Role;
use App\Models\PitchDay;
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
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The jury of a pitch day (Phase 7 contract §8.2): active teachers and administrators of the institution, added and
 * removed through PitchDayService (never Filament's attach), which authorises `manageJury` and notifies the juror.
 */
class JurorsRelationManager extends RelationManager
{
    protected static string $relationship = 'jurors';

    protected static string|BackedEnum|null $icon = Heroicon::OutlinedUserGroup;

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('incubator.sections.jurors');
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
            ->recordTitle(fn (User $record): string => $record->display_name)
            ->columns([
                TextColumn::make('display_name')
                    ->label(__('models.attributes.juror'))
                    ->state(fn (User $record): string => $record->display_name),
                TextColumn::make('email')
                    ->label(__('models.attributes.email')),
            ])
            ->headerActions([
                Action::make('addJuror')
                    ->label(__('incubator.actions.add_juror'))
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->visible(fn (): bool => (bool) auth()->user()?->can('manageJury', $this->day()))
                    ->schema([
                        Select::make('user_id')
                            ->label(__('models.attributes.juror'))
                            ->required()
                            ->searchable()
                            ->options(fn (): array => $this->candidates()
                                ->orderBy('users.name')
                                ->limit(300)
                                ->get()
                                ->mapWithKeys(fn (User $user): array => [(int) $user->getKey() => $user->display_name])
                                ->all()),
                    ])
                    ->action(function (array $data): void {
                        $juror = $this->candidates()->whereKey((int) ($data['user_id'] ?? 0))->first();

                        $this->run(function (User $actor) use ($juror): void {
                            if ($juror === null) {
                                throw new IncubatorException(__('incubator.errors.invalid_juror'));
                            }

                            app(PitchDayService::class)->addJuror($actor, $this->day(), $juror);
                        }, 'incubator.toasts.juror_added');
                    }),
            ])
            ->recordActions([
                Action::make('removeJuror')
                    ->label(__('incubator.actions.remove'))
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('danger')
                    ->visible(fn (): bool => (bool) auth()->user()?->can('manageJury', $this->day()))
                    ->requiresConfirmation()
                    ->modalDescription(__('incubator.actions.remove_juror_description'))
                    ->action(fn (User $record) => $this->run(
                        fn (User $actor) => app(PitchDayService::class)->removeJuror($actor, $this->day(), $record),
                        'incubator.toasts.juror_removed',
                    )),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading(__('incubator.empty_jurors'));
    }

    /**
     * Active teachers and administrators of the pitch day's institution not yet on the jury.
     *
     * @return Builder<User>
     */
    private function candidates(): Builder
    {
        $day = $this->day();

        return User::withoutInstitutionScope()
            ->active()
            ->role([Role::Teacher->value, Role::InstitutionAdmin->value, Role::Admin->value])
            ->where('users.institution_id', $day->institution_id)
            ->whereNotIn('users.id', $day->jurors()->select('users.id'));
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

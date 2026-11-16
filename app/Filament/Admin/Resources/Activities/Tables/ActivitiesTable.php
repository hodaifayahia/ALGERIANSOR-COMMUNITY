<?php

namespace App\Filament\Admin\Resources\Activities\Tables;

use App\Filament\Admin\Resources\Activities\Support\ActivityPresenter;
use App\Filament\Exports\ActivityExporter;
use App\Models\Activity;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\Indicator;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Audit trail table, newest first. The columns are shared with the activity tab of the member page.
 * Read-only: the only bulk action is the export (spec 7.1), offered to whoever may read the log.
 *
 * Institution scoping (ADR-041, D10): the entries come through the App\Models\Activity scope, so an institution
 * administrator reads only the entries of their institution (never the platform-level entries, which have none).
 * The causer is resolved without the institution scope (D19): a national administrator acting in an institution is
 * named, and searching entries by causer name finds them; the causer filter only offers members of the view.
 */
class ActivitiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::withRelations($query))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns(static::columns())
            ->filters(static::filters())
            ->recordActions([
                ViewAction::make()
                    ->iconButton()
                    ->modalHeading(fn (Activity $record): string => ActivityPresenter::eventLabel($record->event)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(ActivityExporter::class)
                        ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                        ->options(fn (): array => ActivityExporter::exportOptions())
                        ->authorize('viewAny'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateHeading(__('admin.activities.empty_state.heading'))
            ->emptyStateDescription(__('admin.activities.empty_state.description'));
    }

    /**
     * Causers and subjects in one query each, deleted members included. The soft-delete scope is removed on the
     * relation itself, as Spatie's `Activity::subject()` does, rather than in a per-type `constrain()` callback:
     * the exports serialize this query for their queued jobs, and such callbacks cannot be serialized. Only
     * members are soft-deleted, so the other subject types are unaffected. Member subjects also bring their roles
     * (a plain `morphWith()` array, no callback): the subject link checks UserPolicy::view, which reads the subject's
     * roles for institution administrators, and would otherwise run one roles query per member row.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function withRelations(Builder $query): Builder
    {
        $withTrashed = fn (Relation $relation): Relation => $relation->withoutGlobalScope(SoftDeletingScope::class);

        return $query->with([
            'causer' => $withTrashed,
            'subject' => function (Relation $relation) use ($withTrashed): Relation {
                if ($relation instanceof MorphTo) {
                    $relation->morphWith([User::class => ['roles']]);
                }

                return $withTrashed($relation);
            },
        ]);
    }

    /**
     * @return array<Column>
     */
    public static function columns(bool $withSubject = true): array
    {
        return array_values(array_filter([
            TextColumn::make('created_at')
                ->label(__('admin.activities.fields.date'))
                ->isoDateTime()
                ->description(fn (Activity $record): ?string => $record->created_at?->diffForHumans())
                ->sortable(),
            TextColumn::make('causer_name')
                ->label(__('admin.activities.fields.causer'))
                ->state(fn (Activity $record): string => ActivityPresenter::causerName($record))
                ->icon(Heroicon::OutlinedUserCircle)
                ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHasMorph(
                    'causer',
                    [User::class],
                    fn (Builder $users): Builder => $users
                        ->withoutGlobalScopes([SoftDeletingScope::class, InstitutionScope::class])
                        ->where(fn (Builder $users): Builder => $users
                            ->where('name', 'like', '%'.trim($search).'%')
                            ->orWhere('name_ar', 'like', '%'.trim($search).'%')
                            ->orWhere('email', 'like', '%'.trim($search).'%')),
                )),
            TextColumn::make('event')
                ->label(__('admin.activities.fields.event'))
                ->badge()
                ->formatStateUsing(fn (?string $state): string => ActivityPresenter::eventLabel($state))
                ->color(fn (?string $state): string => ActivityPresenter::eventColor($state))
                ->placeholder(ActivityPresenter::eventLabel(null)),
            $withSubject ? TextColumn::make('subject_type')
                ->label(__('admin.activities.fields.subject'))
                ->state(fn (Activity $record): ?string => ActivityPresenter::subjectColumnLabel($record))
                ->description(fn (Activity $record): ?string => ActivityPresenter::subjectTitle($record))
                ->url(fn (Activity $record): ?string => ActivityPresenter::subjectUrl($record))
                ->placeholder(__('admin.common.none')) : null,
            TextColumn::make('changed_attributes')
                ->label(__('admin.activities.fields.changes'))
                ->state(fn (Activity $record): array => ActivityPresenter::changedAttributeLabels($record))
                ->listWithLineBreaks()
                ->limitList(3)
                ->expandableLimitedList()
                ->placeholder(__('admin.common.none'))
                ->toggleable(),
            TextColumn::make('log_name')
                ->label(__('admin.activities.fields.log_name'))
                ->badge()
                ->color('gray')
                ->toggleable(isToggledHiddenByDefault: true),
        ]));
    }

    /**
     * @return array<Filter|SelectFilter>
     */
    public static function filters(): array
    {
        return [
            SelectFilter::make('causer')
                ->label(__('admin.activities.fields.causer'))
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => static::searchMembers($search))
                ->getOptionLabelUsing(fn (mixed $value): ?string => User::withTrashed()->find($value)?->display_name)
                ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                    ? $query
                    : $query
                        ->where('causer_type', Relation::getMorphAlias(User::class))
                        ->where('causer_id', $data['value'])),
            SelectFilter::make('subject_type')
                ->label(__('admin.activities.fields.subject_type'))
                ->options(fn (): array => ActivityPresenter::subjectTypeOptions()),
            SelectFilter::make('event')
                ->label(__('admin.activities.fields.event'))
                ->options(fn (): array => ActivityPresenter::eventOptions()),
            Filter::make('created_at')
                ->label(__('admin.activities.fields.date'))
                ->schema([
                    DatePicker::make('from')
                        ->label(__('admin.activities.filters.from')),
                    DatePicker::make('until')
                        ->label(__('admin.activities.filters.until')),
                ])
                ->query(fn (Builder $query, array $data): Builder => $query
                    ->when($data['from'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '>=', $date))
                    ->when($data['until'] ?? null, fn (Builder $query, string $date): Builder => $query->whereDate('created_at', '<=', $date)))
                ->indicateUsing(function (array $data): array {
                    $indicators = [];

                    if (filled($data['from'] ?? null)) {
                        $indicators[] = Indicator::make(__('admin.activities.filters.from_indicator', ['date' => CarbonImmutable::parse($data['from'])->isoFormat('LL')]))
                            ->removeField('from');
                    }

                    if (filled($data['until'] ?? null)) {
                        $indicators[] = Indicator::make(__('admin.activities.filters.until_indicator', ['date' => CarbonImmutable::parse($data['until'])->isoFormat('LL')]))
                            ->removeField('until');
                    }

                    return $indicators;
                }),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected static function searchMembers(string $search): array
    {
        $term = '%'.trim($search).'%';

        return User::withTrashed()
            ->where(fn (Builder $query): Builder => $query
                ->where('name', 'like', $term)
                ->orWhere('name_ar', 'like', $term)
                ->orWhere('email', 'like', $term))
            ->orderBy('name')
            ->limit(25)
            ->get()
            ->mapWithKeys(fn (User $user): array => [$user->getKey() => $user->display_name])
            ->all();
    }
}

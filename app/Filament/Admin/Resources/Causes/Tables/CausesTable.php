<?php

namespace App\Filament\Admin\Resources\Causes\Tables;

use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Filament\Exports\CauseExporter;
use App\Models\Cause;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Causes table: the shared causes (SDGs and national causes) and the local causes of the view (ADR-041, D9), each
 * marked "Shared" or with its institution. Edit and delete follow CausePolicy (shared causes: national administrators
 * only); the bulk deletion authorises each cause, the export is query-scoped.
 */
class CausesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('institution')->withCount('users'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->columns([
                ColorColumn::make('color')->visibleFrom('md')
                    ->label(__('models.attributes.color'))
                    ->tooltip(fn (Cause $record): string => $record->color)
                    ->copyable()
                    ->copyMessage(__('admin.common.copied')),
                IconColumn::make('icon')->visibleFrom('md')
                    ->label(__('models.attributes.icon'))
                    ->icon(fn (Cause $record): Heroicon => $record->heroicon() ?? Heroicon::OutlinedQuestionMarkCircle)
                    ->color(fn (Cause $record): string => $record->heroicon() !== null ? 'primary' : 'gray')
                    ->alignCenter(),
                TextColumn::make('sdg_number')->visibleFrom('md')
                    ->label(__('admin.causes.fields.sdg'))
                    ->formatStateUsing(fn (?int $state): ?string => $state !== null ? __('admin.causes.fields.sdg_badge', ['number' => $state]) : null)
                    ->badge()
                    ->color('info')
                    ->placeholder(__('admin.causes.fields.local_cause'))
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->description(fn (Cause $record): ?string => filled($record->short_name) ? $record->short_name : null)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['name', 'short_name'], $search))
                    ->wrap(),
                TextColumn::make('scope')->visibleFrom('md')
                    ->label(__('models.attributes.institution'))
                    ->state(fn (Cause $record): string => $record->isShared()
                        ? __('admin.causes.fields.shared')
                        : ($record->institution->name ?? __('admin.common.not_set')))
                    ->badge()
                    ->color(fn (Cause $record): string => $record->isShared() ? 'gray' : 'primary'),
                TextColumn::make('users_count')->visibleFrom('md')
                    ->label(__('models.attributes.members_count'))
                    ->numeric()
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('sort_order')
                    ->label(__('models.attributes.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label(__('models.attributes.is_active'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                TernaryFilter::make('sdg')
                    ->label(__('admin.causes.filters.type'))
                    ->trueLabel(__('admin.causes.filters.sdg_only'))
                    ->falseLabel(__('admin.causes.filters.local_only'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('sdg_number'),
                        false: fn (Builder $query): Builder => $query->whereNull('sdg_number'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                TernaryFilter::make('shared')
                    ->label(__('admin.causes.filters.scope'))
                    ->trueLabel(__('admin.causes.filters.shared_only'))
                    ->falseLabel(__('admin.causes.filters.institution_only'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNull('causes.institution_id'),
                        false: fn (Builder $query): Builder => $query->whereNotNull('causes.institution_id'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                InstitutionFields::filter(),
                TernaryFilter::make('is_active')
                    ->label(__('models.attributes.is_active')),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()
                        ->exporter(CauseExporter::class)
                        ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                        ->options(fn (): array => CauseExporter::exportOptions())
                        ->authorize('viewAny'),
                    DeleteBulkAction::make()
                        ->authorizeIndividualRecords('delete'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedHeart)
            ->emptyStateHeading(__('admin.causes.empty_state.heading'))
            ->emptyStateDescription(__('admin.causes.empty_state.description'));
    }
}

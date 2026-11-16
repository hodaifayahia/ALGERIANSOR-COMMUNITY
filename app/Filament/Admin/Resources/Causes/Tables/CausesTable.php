<?php

namespace App\Filament\Admin\Resources\Causes\Tables;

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

class CausesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('users'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->columns([
                ColorColumn::make('color')
                    ->label(__('models.attributes.color'))
                    ->tooltip(fn (Cause $record): string => $record->color)
                    ->copyable()
                    ->copyMessage(__('admin.common.copied')),
                IconColumn::make('icon')
                    ->label(__('models.attributes.icon'))
                    ->icon(fn (Cause $record): Heroicon => $record->heroicon() ?? Heroicon::OutlinedQuestionMarkCircle)
                    ->color(fn (Cause $record): string => $record->heroicon() !== null ? 'primary' : 'gray')
                    ->alignCenter(),
                TextColumn::make('sdg_number')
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
                TextColumn::make('users_count')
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

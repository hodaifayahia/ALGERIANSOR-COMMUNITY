<?php

namespace App\Filament\Admin\Resources\Badges\Tables;

use App\Filament\Admin\Resources\Support\TranslatableSearch;
use App\Models\Badge;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The badge catalogue (Phase 8 contract §8.2): icon and name, rule (metric ≥ threshold, or manual), holders, order and
 * active flag; trashed badges behind the trashed filter (restore / force delete per BadgePolicy).
 */
class BadgesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('users'))
            ->defaultSort(fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.fields.name'))
                    ->badge()
                    ->color(fn (Badge $record): string => $record->color)
                    ->icon(fn (Badge $record): Heroicon => $record->heroicon())
                    ->description(fn (Badge $record): string => $record->key)
                    ->searchable(query: fn (Builder $query, string $search): Builder => TranslatableSearch::apply($query, ['name'], $search)),
                TextColumn::make('metric')
                    ->label(__('models.attributes.metric'))
                    ->badge()
                    ->color('gray')
                    ->placeholder(__('recognition.badges.manual_only')),
                TextColumn::make('threshold')
                    ->label(__('models.attributes.threshold'))
                    ->numeric()
                    ->placeholder('—')
                    ->alignCenter(),
                TextColumn::make('users_count')
                    ->label(__('recognition.badges.holders_count'))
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
                TernaryFilter::make('is_active')
                    ->label(__('models.attributes.is_active')),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
                RestoreAction::make()->iconButton(),
                ForceDeleteAction::make()->iconButton(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedCheckBadge);
    }
}

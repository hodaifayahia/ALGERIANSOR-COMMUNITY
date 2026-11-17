<?php

namespace App\Filament\Admin\Resources\PitchDays\Tables;

use App\Enums\PitchDayStatus;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The pitch days table (Phase 7 contract §8.2): title, date, status, jurors, entries and institution.
 */
class PitchDaysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('institution')->withCount(['jurors', 'entries']))
            ->defaultSort('held_on', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->searchable(),
                TextColumn::make('held_on')
                    ->label(__('models.attributes.held_on'))
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('models.attributes.pitch_day_status'))
                    ->badge(),
                TextColumn::make('jurors_count')->visibleFrom('md')
                    ->label(__('incubator.fields.jurors_count'))
                    ->numeric(),
                TextColumn::make('entries_count')->visibleFrom('md')
                    ->label(__('incubator.fields.entries_count'))
                    ->numeric(),
                InstitutionFields::column(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.pitch_day_status'))
                    ->options(PitchDayStatus::class),
                InstitutionFields::filter(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}

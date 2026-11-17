<?php

namespace App\Filament\Shared\Resources\Initiatives\Tables;

use App\Enums\HoursStatus;
use App\Enums\InitiativeStatus;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Initiative;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Table of InitiativeResource (Phases 5-6 contract §8.2): status, dates, volunteers against slots and hours waiting
 * for review.
 */
class InitiativesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['supervisor', 'institution'])
                ->withCount([
                    'activeVolunteers',
                    'hours as pending_hours_count' => fn (Builder $query): Builder => $query->where('status', HoursStatus::Pending->value),
                ]))
            ->defaultSort('starts_on', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->weight(FontWeight::Medium)
                    ->searchable()
                    ->limit(60),
                TextColumn::make('status')
                    ->label(__('models.attributes.initiative_status'))
                    ->badge(),
                TextColumn::make('starts_on')->visibleFrom('md')
                    ->label(__('models.attributes.starts_on'))
                    ->date()
                    ->sortable(),
                TextColumn::make('ends_on')->visibleFrom('md')
                    ->label(__('models.attributes.ends_on'))
                    ->date()
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('active_volunteers_count')->visibleFrom('md')
                    ->label(__('volunteering.resource.columns.volunteers'))
                    ->formatStateUsing(fn (int $state, Initiative $record): string => $record->slots === null
                        ? (string) $state
                        : $state.' / '.$record->slots),
                TextColumn::make('pending_hours_count')->visibleFrom('md')
                    ->label(__('volunteering.resource.columns.pending_hours'))
                    ->badge()
                    ->color(fn (int $state): string => $state > 0 ? 'warning' : 'gray'),
                TextColumn::make('supervisor.display_name')->visibleFrom('md')
                    ->label(__('models.attributes.supervisor'))
                    ->placeholder('—')
                    ->visible(fn (): bool => Filament::getCurrentPanel()?->getId() === 'admin')
                    ->toggleable(),
                InstitutionFields::column(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.initiative_status'))
                    ->options(InitiativeStatus::class),
                InstitutionFields::filter(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedHandRaised)
            ->emptyStateHeading(__('volunteering.resource.empty'));
    }
}

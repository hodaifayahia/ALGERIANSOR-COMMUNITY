<?php

namespace App\Filament\Admin\Resources\PointEntries\Tables;

use App\Enums\PointSource;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Shared\Pages\Recognition\MyAchievements;
use App\Models\PointEntry;
use App\Models\VolunteerHour;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The points ledger of the institution (Phase 8 contract §8.2, ADR P8-H): member, source and subject (or the reason of
 * a manual adjustment), signed points, date; filters by source and institution. Read-only (append-only ledger).
 */
class PointEntriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['user', 'awarder', 'institution'])
                ->with('subject', fn (Relation $morph) => $morph instanceof MorphTo
                    ? $morph->morphWith([VolunteerHour::class => ['initiative']])
                    : $morph))
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc('created_at')->orderByDesc('id'))
            ->columns([
                TextColumn::make('user.name')
                    ->label(__('recognition.leaderboard.member'))
                    ->state(fn (PointEntry $record): string => $record->user->display_name ?? '—')
                    ->searchable(['name', 'email']),
                TextColumn::make('source')
                    ->label(__('models.attributes.source'))
                    ->badge()
                    ->color(fn (PointEntry $record): string => $record->source === PointSource::Manual ? 'warning' : 'gray'),
                TextColumn::make('subject')->visibleFrom('md')
                    ->label(__('models.attributes.subject'))
                    ->state(fn (PointEntry $record): string => MyAchievements::describe($record))
                    ->description(fn (PointEntry $record): ?string => $record->awarder?->display_name)
                    ->wrap(),
                InstitutionFields::column(),
                TextColumn::make('points')
                    ->label(__('models.attributes.points'))
                    ->numeric()
                    ->color(fn (PointEntry $record): string => $record->points >= 0 ? 'success' : 'danger')
                    ->alignCenter(),
                TextColumn::make('created_at')->visibleFrom('md')
                    ->label(__('models.attributes.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('source')
                    ->label(__('models.attributes.source'))
                    ->options(PointSource::class),
                InstitutionFields::filter(),
            ])
            ->emptyStateIcon(Heroicon::OutlinedCalculator)
            ->emptyStateHeading(__('recognition.points.empty'));
    }
}

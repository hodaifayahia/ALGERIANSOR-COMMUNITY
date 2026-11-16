<?php

namespace App\Filament\Admin\Resources\Activities\Schemas;

use App\Filament\Admin\Resources\Activities\Support\ActivityPresenter;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Schema;
use Spatie\Activitylog\Models\Activity;

/**
 * Details of one audit entry (view modal), with a readable old → new comparison of the changes.
 */
class ActivityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'sm' => 2])
            ->components([
                TextEntry::make('created_at')
                    ->label(__('admin.activities.fields.date'))
                    ->isoDateTime(),
                TextEntry::make('event')
                    ->label(__('admin.activities.fields.event'))
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => ActivityPresenter::eventLabel($state))
                    ->color(fn (?string $state): string => ActivityPresenter::eventColor($state))
                    ->placeholder(ActivityPresenter::eventLabel(null)),
                TextEntry::make('causer_name')
                    ->label(__('admin.activities.fields.causer'))
                    ->state(fn (Activity $record): string => ActivityPresenter::causerName($record)),
                TextEntry::make('subject_summary')
                    ->label(__('admin.activities.fields.subject'))
                    ->state(fn (Activity $record): ?string => ActivityPresenter::subjectSummary($record))
                    ->url(fn (Activity $record): ?string => ActivityPresenter::subjectUrl($record))
                    ->placeholder(__('admin.common.none')),
                TextEntry::make('reason')
                    ->label(__('admin.activities.fields.reason'))
                    ->state(fn (Activity $record): ?string => ActivityPresenter::reason($record))
                    ->visible(fn (Activity $record): bool => ActivityPresenter::reason($record) !== null)
                    ->columnSpanFull(),
                ViewEntry::make('changes')
                    ->label(__('admin.activities.changes.heading'))
                    ->view('filament.admin.activities.changes')
                    ->state(fn (Activity $record): array => ActivityPresenter::changes($record))
                    ->columnSpanFull(),
                TextEntry::make('log_name')
                    ->label(__('admin.activities.fields.log_name'))
                    ->badge()
                    ->color('gray'),
            ]);
    }
}

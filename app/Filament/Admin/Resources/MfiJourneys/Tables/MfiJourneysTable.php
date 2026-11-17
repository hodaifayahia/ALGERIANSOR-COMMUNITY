<?php

namespace App\Filament\Admin\Resources\MfiJourneys\Tables;

use App\Enums\MfiStage;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\MfiJourney;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The committee's journeys table (Phase 7 contract §8.2): student, venture, stage, mentor, pending submission and
 * social enterprise; filters stage, has mentor and institution.
 */
class MfiJourneysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['institution', 'student', 'mentor'])
                ->withExists('pendingSubmission'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('student.display_name')
                    ->label(__('models.attributes.student')),
                TextColumn::make('venture_name')
                    ->label(__('models.attributes.venture_name'))
                    ->description(fn (MfiJourney $record): ?string => $record->tagline)
                    ->placeholder(__('admin.common.not_set'))
                    ->searchable()
                    ->wrap(),
                TextColumn::make('stage')
                    ->label(__('models.attributes.stage'))
                    ->badge(),
                TextColumn::make('mentor.display_name')->visibleFrom('md')
                    ->label(__('models.attributes.mentor'))
                    ->placeholder(__('admin.common.not_set')),
                IconColumn::make('pending_submission_exists')->visibleFrom('md')
                    ->label(__('incubator.fields.pending_submission'))
                    ->boolean(),
                IconColumn::make('is_social_enterprise')->visibleFrom('md')
                    ->label(__('models.attributes.is_social_enterprise'))
                    ->boolean(),
                InstitutionFields::column(),
            ])
            ->filters([
                SelectFilter::make('stage')
                    ->label(__('models.attributes.stage'))
                    ->options(MfiStage::class),
                TernaryFilter::make('has_mentor')
                    ->label(__('incubator.fields.has_mentor'))
                    ->nullable()
                    ->attribute('mentor_id'),
                InstitutionFields::filter(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}

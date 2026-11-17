<?php

namespace App\Filament\Admin\Resources\Projects\Tables;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Project;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The committee's projects table (Phase 7 contract §8.2): title, lead, category, status, submitted/assigned reviews,
 * average total, votes and submission date; filters status, category, institution and deleted projects.
 */
class ProjectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['institution', 'lead'])
                ->withCount(['reviews', 'submittedReviews', 'votes'])
                ->withAvg('submittedReviews', 'total'))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->searchable()
                    ->weight(FontWeight::Medium)
                    ->wrap(),
                TextColumn::make('lead.display_name')
                    ->label(__('models.attributes.lead'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('category')
                    ->label(__('models.attributes.project_category'))
                    ->badge()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('models.attributes.project_status'))
                    ->badge(),
                TextColumn::make('reviews_count')
                    ->label(__('projects.admin.columns.reviews'))
                    ->state(fn (Project $record): string => __('projects.admin.columns.reviews_state', [
                        'submitted' => (int) $record->getAttribute('submitted_reviews_count'),
                        'assigned' => (int) $record->getAttribute('reviews_count'),
                    ])),
                TextColumn::make('submitted_reviews_avg_total')
                    ->label(__('projects.admin.columns.average'))
                    ->numeric(2)
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('votes_count')
                    ->label(__('models.attributes.votes'))
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('submitted_at')
                    ->label(__('models.attributes.submitted_at'))
                    ->date()
                    ->placeholder('—')
                    ->sortable(),
                InstitutionFields::column(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('models.attributes.project_status'))
                    ->options(ProjectStatus::class),
                SelectFilter::make('category')
                    ->label(__('models.attributes.project_category'))
                    ->options(ProjectCategory::class),
                InstitutionFields::filter(),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}

<?php

namespace App\Filament\Exports;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Models\Project;
use Carbon\CarbonInterface;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Export of the student projects of the institution view (Phase 9 contract §0.1, ADR P9-E), scoped by the
 * queued-export context like UserExporter (ADR-041). Data minimised (Law 18-07): the team lead's name and the team
 * size only; no decision note, budget or contact details.
 */
class ProjectExporter extends LocalizedExporter
{
    protected static ?string $model = Project::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('uuid')
                ->label(__('admin.exports.columns.uuid'))
                ->enabledByDefault(false),
            ExportColumn::make('title')
                ->label(__('models.attributes.title'))
                ->preventFormulaInjection(),
            ExportColumn::make('category')
                ->label(__('models.attributes.category'))
                ->formatStateUsing(fn (?ProjectCategory $state): ?string => $state?->getLabel()),
            ExportColumn::make('status')
                ->label(__('models.attributes.project_status'))
                ->formatStateUsing(fn (?ProjectStatus $state): ?string => $state?->getLabel()),
            ExportColumn::make('lead.name')
                ->label(__('models.attributes.lead'))
                ->preventFormulaInjection(),
            ExportColumn::make('members_count')
                ->label(__('models.attributes.members_count')),
            ExportColumn::make('is_public')
                ->label(__('models.attributes.is_public'))
                ->state(fn (Project $record): string => static::yesNo($record->is_public)),
            ExportColumn::make('submitted_at')
                ->label(__('models.attributes.submitted_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d')),
            ExportColumn::make('decided_at')
                ->label(__('models.attributes.decided_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d')),
            ExportColumn::make('completed_at')
                ->label(__('models.attributes.completed_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d')),
        ];
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with('lead')->withCount('members');
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('insights.reports.records.projects');
    }
}

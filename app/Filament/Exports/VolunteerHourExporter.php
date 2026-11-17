<?php

namespace App\Filament\Exports;

use App\Enums\HoursStatus;
use App\Models\VolunteerHour;
use Carbon\CarbonInterface;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Export of the volunteer hours of the institution view (Phase 9 contract §0.1, ADR P9-E), scoped by the queued-export
 * context like UserExporter (ADR-041). Data minimised (Law 18-07): no contact details, and neither the volunteer's
 * description nor the reviewer's note.
 */
class VolunteerHourExporter extends LocalizedExporter
{
    protected static ?string $model = VolunteerHour::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('uuid')
                ->label(__('admin.exports.columns.uuid'))
                ->enabledByDefault(false),
            ExportColumn::make('initiative.title')
                ->label(__('admin.exports.columns.initiative'))
                ->preventFormulaInjection(),
            ExportColumn::make('user.name_ar')
                ->label(__('models.attributes.name_ar'))
                ->preventFormulaInjection(),
            ExportColumn::make('user.name')
                ->label(__('models.attributes.name'))
                ->preventFormulaInjection(),
            ExportColumn::make('worked_on')
                ->label(__('models.attributes.worked_on'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d')),
            ExportColumn::make('hours')
                ->label(__('models.attributes.hours')),
            ExportColumn::make('status')
                ->label(__('models.attributes.hours_status'))
                ->formatStateUsing(fn (?HoursStatus $state): ?string => $state?->getLabel()),
            ExportColumn::make('reviewed_at')
                ->label(__('models.attributes.reviewed_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d H:i')),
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
        return $query->with(['initiative', 'user']);
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('insights.reports.records.volunteer_hours');
    }
}

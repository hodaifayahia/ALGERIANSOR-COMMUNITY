<?php

namespace App\Filament\Exports;

use App\Filament\Admin\Resources\Activities\Support\ActivityPresenter;
use App\Filament\Admin\Resources\Activities\Tables\ActivitiesTable;
use Carbon\CarbonInterface;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

/**
 * Audit trail export (CSV and XLSX), as the activity log table shows it: when, by whom, what happened and to
 * which record, with the labels of the changed fields. The raw `properties` and `attribute_changes` payloads are
 * never exported: they can hold personal data (the reason given for an account decision, previous and new e-mail
 * addresses…). The record's public identifier, the raw description and the log name are opt-in.
 */
class ActivityExporter extends LocalizedExporter
{
    protected static ?string $model = Activity::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('created_at')
                ->label(__('admin.activities.fields.date'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d H:i:s')),
            ExportColumn::make('causer_name')
                ->label(__('admin.activities.fields.causer'))
                ->state(fn (Activity $record): string => ActivityPresenter::causerName($record))
                ->preventFormulaInjection(),
            ExportColumn::make('event')
                ->label(__('admin.activities.fields.event'))
                ->formatStateUsing(fn (?string $state): string => ActivityPresenter::eventLabel($state)),
            ExportColumn::make('subject_type')
                ->label(__('admin.activities.fields.subject_type'))
                ->state(fn (Activity $record): ?string => ActivityPresenter::subjectColumnLabel($record)),
            ExportColumn::make('subject')
                ->label(__('admin.activities.fields.subject'))
                ->state(fn (Activity $record): ?string => ActivityPresenter::subjectTitle($record))
                ->preventFormulaInjection(),
            ExportColumn::make('subject_uuid')
                ->label(__('admin.exports.columns.subject_uuid'))
                ->state(fn (Activity $record): ?string => static::publicIdentifierOf($record->subject))
                ->enabledByDefault(false),
            ExportColumn::make('changed_attributes')
                ->label(__('admin.activities.fields.changes'))
                ->state(fn (Activity $record): string => implode(__('admin.common.list_separator'), ActivityPresenter::changedAttributeLabels($record))),
            ExportColumn::make('description')
                ->label(__('models.attributes.description'))
                ->enabledByDefault(false)
                ->preventFormulaInjection(),
            ExportColumn::make('log_name')
                ->label(__('admin.activities.fields.log_name'))
                ->enabledByDefault(false),
        ];
    }

    /**
     * Causers and subjects in one query each, deleted members included, as in the table.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function modifyQuery(Builder $query): Builder
    {
        return ActivitiesTable::withRelations($query);
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('admin.exports.records.activities');
    }

    /**
     * Public UUID of the record (the bigint key stays internal), or null when there is none: settings entries,
     * records that no longer exist.
     */
    protected static function publicIdentifierOf(?Model $subject): ?string
    {
        $uuid = $subject?->getAttribute('uuid');

        return is_string($uuid) && $uuid !== '' ? $uuid : null;
    }
}

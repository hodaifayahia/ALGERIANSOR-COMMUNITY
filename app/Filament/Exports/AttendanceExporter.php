<?php

namespace App\Filament\Exports;

use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Export of the event registrations of the institution view (Phase 9 contract §0.1, ADR P9-E). Registrations carry no
 * institution, so the query keeps only those whose event is visible (the event's InstitutionScope, applied with the
 * institution state of the request that started the export, ADR-041). Data minimised (Law 18-07): the participant's
 * names only, no e-mail, phone or ticket code.
 */
class AttendanceExporter extends LocalizedExporter
{
    protected static ?string $model = EventRegistration::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('uuid')
                ->label(__('admin.exports.columns.uuid'))
                ->enabledByDefault(false),
            ExportColumn::make('event.title')
                ->label(__('admin.exports.columns.event'))
                ->preventFormulaInjection(),
            ExportColumn::make('event.starts_at')
                ->label(__('models.attributes.starts_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d H:i')),
            ExportColumn::make('member_name_ar')
                ->label(__('models.attributes.name_ar'))
                ->state(fn (EventRegistration $record): ?string => static::nameOf($record->user, 'name_ar'))
                ->preventFormulaInjection(),
            ExportColumn::make('member_name')
                ->label(__('models.attributes.name'))
                ->state(fn (EventRegistration $record): ?string => static::nameOf($record->user, 'name'))
                ->preventFormulaInjection(),
            ExportColumn::make('status')
                ->label(__('models.attributes.registration_status'))
                ->formatStateUsing(fn (?RegistrationStatus $state): ?string => $state?->getLabel()),
            ExportColumn::make('created_at')
                ->label(__('admin.exports.columns.registered_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d H:i')),
            ExportColumn::make('checked_in_at')
                ->label(__('models.attributes.checked_in_at'))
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
        return $query->whereHas('event')->with(['event', 'user']);
    }

    /**
     * A name of the member, or null when the account is gone.
     */
    protected static function nameOf(?User $user, string $attribute): ?string
    {
        $name = $user?->getAttribute($attribute);

        return is_string($name) ? $name : null;
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('insights.reports.records.attendance');
    }
}

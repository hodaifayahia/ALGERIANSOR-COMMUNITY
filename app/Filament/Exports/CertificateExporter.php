<?php

namespace App\Filament\Exports;

use App\Enums\CertificateType;
use App\Models\Certificate;
use Carbon\CarbonInterface;
use Filament\Actions\Exports\ExportColumn;

/**
 * Export of the certificates of the institution view (Phase 9 contract §0.1, ADR P9-E), scoped by the queued-export
 * context like UserExporter (ADR-041). The title is the one snapshotted at issue, in the export language. Data
 * minimised (Law 18-07): the holder's name as printed, no contact details and no revocation reason.
 */
class CertificateExporter extends LocalizedExporter
{
    protected static ?string $model = Certificate::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('code')
                ->label(__('models.attributes.code'))
                ->preventFormulaInjection(),
            ExportColumn::make('type')
                ->label(__('models.attributes.certificate_type'))
                ->formatStateUsing(fn (?CertificateType $state): ?string => $state?->getLabel()),
            ExportColumn::make('holder_name')
                ->label(__('models.attributes.holder_name'))
                ->preventFormulaInjection(),
            ExportColumn::make('title')
                ->label(__('models.attributes.title'))
                ->state(fn (Certificate $record): ?string => static::titleOf($record))
                ->preventFormulaInjection(),
            ExportColumn::make('hours')
                ->label(__('models.attributes.hours')),
            ExportColumn::make('issued_at')
                ->label(__('models.attributes.issued_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d')),
            ExportColumn::make('revoked')
                ->label(__('admin.exports.columns.revoked'))
                ->state(fn (Certificate $record): string => static::yesNo($record->isRevoked())),
            ExportColumn::make('revoked_at')
                ->label(__('models.attributes.revoked_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d')),
        ];
    }

    /**
     * The title in the current (export) language, falling back to the Arabic snapshot.
     */
    protected static function titleOf(Certificate $record): ?string
    {
        $title = $record->getTranslation('title', app()->getLocale());

        return $title !== '' ? $title : null;
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('insights.reports.records.certificates');
    }
}

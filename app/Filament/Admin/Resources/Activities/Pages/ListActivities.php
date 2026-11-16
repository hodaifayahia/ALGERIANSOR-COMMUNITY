<?php

namespace App\Filament\Admin\Resources\Activities\Pages;

use App\Filament\Admin\Resources\Activities\ActivityResource;
use App\Filament\Exports\ActivityExporter;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ListRecords;

class ListActivities extends ListRecords
{
    protected static string $resource = ActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->exporter(ActivityExporter::class)
                ->pluralModelLabel(fn (): string => ActivityResource::getPluralModelLabel())
                ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                ->options(fn (): array => ActivityExporter::exportOptions())
                ->authorize('viewAny'),
        ];
    }
}

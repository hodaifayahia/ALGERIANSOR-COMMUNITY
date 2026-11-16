<?php

namespace App\Filament\Admin\Resources\Causes\Pages;

use App\Filament\Admin\Resources\Causes\CauseResource;
use App\Filament\Exports\CauseExporter;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ListRecords;

class ListCauses extends ListRecords
{
    protected static string $resource = CauseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->exporter(CauseExporter::class)
                ->pluralModelLabel(fn (): string => CauseResource::getPluralModelLabel())
                ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                ->options(fn (): array => CauseExporter::exportOptions())
                ->authorize('viewAny'),
            CreateAction::make(),
        ];
    }
}

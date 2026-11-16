<?php

namespace App\Filament\Admin\Resources\Faculties\Pages;

use App\Filament\Admin\Resources\Faculties\FacultyResource;
use App\Filament\Exports\FacultyExporter;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ListRecords;

class ListFaculties extends ListRecords
{
    protected static string $resource = FacultyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->exporter(FacultyExporter::class)
                ->pluralModelLabel(fn (): string => FacultyResource::getPluralModelLabel())
                ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                ->options(fn (): array => FacultyExporter::exportOptions())
                ->authorize('viewAny'),
            CreateAction::make(),
        ];
    }
}

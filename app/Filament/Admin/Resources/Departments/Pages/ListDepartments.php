<?php

namespace App\Filament\Admin\Resources\Departments\Pages;

use App\Filament\Admin\Resources\Departments\DepartmentResource;
use App\Filament\Exports\DepartmentExporter;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Resources\Pages\ListRecords;

class ListDepartments extends ListRecords
{
    protected static string $resource = DepartmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportAction::make()
                ->exporter(DepartmentExporter::class)
                ->pluralModelLabel(fn (): string => DepartmentResource::getPluralModelLabel())
                ->formats([ExportFormat::Xlsx, ExportFormat::Csv])
                ->options(fn (): array => DepartmentExporter::exportOptions())
                ->authorize('viewAny'),
            CreateAction::make(),
        ];
    }
}

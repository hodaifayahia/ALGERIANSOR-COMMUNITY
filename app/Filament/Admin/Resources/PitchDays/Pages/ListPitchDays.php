<?php

namespace App\Filament\Admin\Resources\PitchDays\Pages;

use App\Filament\Admin\Resources\PitchDays\PitchDayResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * The pitch days of the institution (Phase 7 contract §8.2).
 */
class ListPitchDays extends ListRecords
{
    protected static string $resource = PitchDayResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Admin\Resources\PitchDays\Pages;

use App\Filament\Admin\Resources\PitchDays\PitchDayResource;
use Filament\Resources\Pages\EditRecord;

/**
 * Edit a pitch day, its jurors and entries (Phase 7 contract §8.2).
 */
class EditPitchDay extends EditRecord
{
    protected static string $resource = PitchDayResource::class;
}

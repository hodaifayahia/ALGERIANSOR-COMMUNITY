<?php

namespace App\Filament\Admin\Resources\PitchDays\Pages;

use App\Filament\Admin\Resources\PitchDays\PitchDayResource;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use Filament\Resources\Pages\CreateRecord;

/**
 * A new pitch day (Phase 7 contract §8.2).
 */
class CreatePitchDay extends CreateRecord
{
    protected static string $resource = PitchDayResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['institution_id'] = InstitutionFields::resolve($data['institution_id'] ?? null);

        return $data;
    }
}

<?php

namespace App\Filament\Admin\Resources\Institutions\Pages;

use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * Only national administrators reach this page (InstitutionPolicy::create).
 */
class CreateInstitution extends CreateRecord
{
    protected static string $resource = InstitutionResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}

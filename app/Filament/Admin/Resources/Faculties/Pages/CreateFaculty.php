<?php

namespace App\Filament\Admin\Resources\Faculties\Pages;

use App\Filament\Admin\Resources\Faculties\FacultyResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * A national administrator chooses the faculty's institution in the form; an institution administrator's faculty
 * belongs to their own institution (BelongsToInstitution fills it and refuses any other).
 */
class CreateFaculty extends CreateRecord
{
    protected static string $resource = FacultyResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}

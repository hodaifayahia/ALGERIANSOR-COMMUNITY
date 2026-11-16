<?php

namespace App\Filament\Admin\Resources\Causes\Pages;

use App\Filament\Admin\Resources\Causes\CauseResource;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Support\Institutions\CurrentInstitution;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * A national administrator who leaves the institution empty creates a shared cause, even while viewing one
 * institution: the creation then runs unrestricted, so BelongsToInstitution does not give it the viewed institution.
 * An institution administrator's cause is a local cause of their own institution.
 */
class CreateCause extends CreateRecord
{
    protected static string $resource = CauseResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        if (! InstitutionFields::actorIsNational()) {
            unset($data['institution_id']);

            return parent::handleRecordCreation($data);
        }

        if (blank($data['institution_id'] ?? null)) {
            $data['institution_id'] = null;

            return CurrentInstitution::instance()->runUnrestricted(fn (): Model => parent::handleRecordCreation($data));
        }

        return parent::handleRecordCreation($data);
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}

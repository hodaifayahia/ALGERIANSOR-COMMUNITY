<?php

namespace App\Filament\Admin\Resources\Spaces\Pages;

use App\Filament\Admin\Resources\Spaces\SpaceResource;
use App\Filament\Admin\Resources\Spaces\Support\SpaceParticipants;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Support\Community\CommunityException;
use App\Support\Community\SpaceMembership;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Creates the space through SpaceMembership::createSpace() with the chosen owner as its first active member. The
 * institution is the national administrator's choice, else the administrator's own (the hidden field is never
 * trusted); passing it tells the service that the administrator was authorised by the resource. The cover is saved
 * by Filament after creation.
 */
class CreateSpace extends CreateRecord
{
    protected static string $resource = SpaceResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $institutionId = InstitutionFields::resolve($data['institution_id'] ?? null);
        $owner = SpaceParticipants::find($institutionId, $data['owner_id'] ?? null);

        if ($institutionId === null || $owner === null) {
            throw ValidationException::withMessages(['data.owner_id' => __('community-admin.validation.not_participant')]);
        }

        $attributes = [
            ...Arr::only($data, ['kind', 'access', 'name', 'description', 'rules']),
            'institution_id' => $institutionId,
        ];

        try {
            return app(SpaceMembership::class)->createSpace($owner, $attributes);
        } catch (CommunityException $exception) {
            throw ValidationException::withMessages(['data.owner_id' => $exception->getMessage()]);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(EditSpace::formErrors($exception));
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}

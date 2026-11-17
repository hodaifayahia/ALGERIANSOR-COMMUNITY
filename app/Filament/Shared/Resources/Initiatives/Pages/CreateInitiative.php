<?php

namespace App\Filament\Shared\Resources\Initiatives\Pages;

use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Models\User;
use App\Support\Volunteering\InitiativeService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Creates an initiative through InitiativeService: teachers supervise what they create; administrators choose the
 * supervisor; the institution is the national administrator's choice, else the actor's own (never the hidden field).
 */
class CreateInitiative extends CreateRecord
{
    protected static string $resource = InitiativeResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();

        if (! $actor instanceof User) {
            throw new LogicException('Creating an initiative needs a signed-in member.');
        }

        if (InstitutionFields::actorIsNational()) {
            $data['institution_id'] = InstitutionFields::resolve($data['institution_id'] ?? null);
        } else {
            unset($data['institution_id']);
        }

        try {
            return app(InitiativeService::class)->create($actor, $data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(EditInitiative::formErrors($exception));
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}

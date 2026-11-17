<?php

declare(strict_types=1);

namespace App\Filament\Shared\Resources\Events\Pages;

use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Shared\Resources\Events\EventResource;
use App\Models\User;
use App\Support\Events\EventService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Creates a draft event organised by the signed-in member through EventService. The institution is the national
 * administrator's choice, else the member's own (the hidden field is never trusted).
 */
class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $actor = Filament::auth()->user();

        if (! $actor instanceof User) {
            throw new AuthorizationException;
        }

        $data['institution_id'] = InstitutionFields::actorIsNational() ? InstitutionFields::resolve($data['institution_id'] ?? null) : null;

        try {
            return app(EventService::class)->create($actor, $data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(EditEvent::formErrors($exception));
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}

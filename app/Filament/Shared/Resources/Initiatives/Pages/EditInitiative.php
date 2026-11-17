<?php

namespace App\Filament\Shared\Resources\Initiatives\Pages;

use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Models\Initiative;
use App\Models\User;
use App\Support\Volunteering\InitiativeService;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Edits an initiative through InitiativeService (the institution never changes; only administrators change the
 * supervisor). Its sessions, volunteers and hours are managed in the relation managers.
 */
class EditInitiative extends EditRecord
{
    protected static string $resource = InitiativeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(function (Initiative $record): bool {
                    app(InitiativeService::class)->delete(self::actor(), $record);

                    return true;
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $data['causes'] = $record instanceof Initiative ? $record->causes()->pluck('causes.id')->map(fn (mixed $id): int => (int) $id)->all() : [];

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Initiative) {
            throw new LogicException('The initiative form edits initiatives.');
        }

        unset($data['institution_id']);

        if (Filament::getCurrentPanel()?->getId() !== 'admin') {
            unset($data['supervisor_id']);
        }

        try {
            return app(InitiativeService::class)->update(self::actor(), $record, $data);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(self::formErrors($exception));
        }
    }

    /**
     * Service validation errors (keyed by attribute) re-keyed to the form state path.
     *
     * @return array<string, list<string>>
     */
    public static function formErrors(ValidationException $exception): array
    {
        $errors = [];

        foreach ($exception->errors() as $key => $messages) {
            $errors['data.'.$key] = array_values(array_map(strval(...), (array) $messages));
        }

        return $errors;
    }

    private static function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Editing an initiative needs a signed-in member.');
        }

        return $user;
    }
}

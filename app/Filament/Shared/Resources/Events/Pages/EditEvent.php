<?php

declare(strict_types=1);

namespace App\Filament\Shared\Resources\Events\Pages;

use App\Filament\Shared\Resources\Events\Actions\EventActions;
use App\Filament\Shared\Resources\Events\EventResource;
use App\Models\Event;
use App\Models\User;
use App\Support\Events\EventService;
use App\Support\Events\EventsException;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Edits an event through EventService (a cancelled event is read-only; a larger capacity promotes the waiting list),
 * with the publish, cancel, check-in and export actions; the registrations relation manager is below the form.
 */
class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EventActions::publish(),
            EventActions::checkIn(),
            EventActions::export(),
            ActionGroup::make([
                EventActions::cancel(),
                EventActions::delete(DeleteAction::make()),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
                ->label(__('events.table.more_actions'))
                ->tooltip(__('events.table.more_actions')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $actor = Filament::auth()->user();

        if (! $record instanceof Event || ! $actor instanceof User) {
            throw new AuthorizationException;
        }

        unset($data['institution_id']);

        try {
            return app(EventService::class)->update($actor, $record, $data);
        } catch (EventsException $exception) {
            throw ValidationException::withMessages(['data.title' => $exception->getMessage()]);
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
}

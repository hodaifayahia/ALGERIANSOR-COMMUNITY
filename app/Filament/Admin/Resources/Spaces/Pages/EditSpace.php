<?php

namespace App\Filament\Admin\Resources\Spaces\Pages;

use App\Filament\Admin\Resources\Spaces\SpaceResource;
use App\Filament\Admin\Resources\Spaces\Support\SpaceParticipants;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Community\CommunityAccess;
use App\Support\Community\CommunityException;
use App\Support\Community\SpaceMembership;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/**
 * Edits a space or club. The institution cannot change (memberships never cross institutions); a new owner goes
 * through SpaceMembership::transferOwnership() (the former owner stays as a coordinator). A space that stops being a
 * club loses its club offices.
 */
class EditSpace extends EditRecord
{
    protected static string $resource = SpaceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ])
                ->label(__('community-admin.table.more_actions'))
                ->tooltip(__('community-admin.table.more_actions')),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();
        $data['owner_id'] = $record instanceof Space ? SpaceParticipants::ownerId($record) : null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof Space) {
            return parent::handleRecordUpdate($record, $data);
        }

        $ownerId = $data['owner_id'] ?? null;
        $record = parent::handleRecordUpdate($record, Arr::only($data, ['kind', 'access', 'name', 'description', 'rules']));
        assert($record instanceof Space);

        if (! $record->isClub()) {
            SpaceMember::query()->where('space_id', $record->getKey())->whereNotNull('club_office')->update(['club_office' => null]);
        }

        if (filled($ownerId) && (int) $ownerId !== SpaceParticipants::ownerId($record)) {
            $this->transferOwnership($record, $ownerId);
        }

        app(CommunityAccess::class)->forget($record);

        return $record;
    }

    protected function transferOwnership(Space $space, mixed $ownerId): void
    {
        $newOwner = SpaceParticipants::find((int) $space->institution_id, $ownerId);
        $actor = Filament::auth()->user();

        if ($newOwner === null || ! $actor instanceof User) {
            throw ValidationException::withMessages(['data.owner_id' => __('community-admin.validation.not_participant')]);
        }

        try {
            app(SpaceMembership::class)->transferOwnership($actor, $space, $newOwner);
        } catch (CommunityException $exception) {
            throw ValidationException::withMessages(['data.owner_id' => $exception->getMessage()]);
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

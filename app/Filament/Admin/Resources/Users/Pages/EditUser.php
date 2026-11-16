<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Actions\UserActions;
use App\Filament\Admin\Resources\Users\Support\AccountAccess;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Editing an account. Roles and e-mail verification go through AccountAccess (audited); the status is
 * read-only here and changes through the account actions of the member page. The save runs in one
 * database transaction, so a refused role change (AccountAccess) leaves the account untouched.
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
            RestoreAction::make(),
            UserActions::forceDelete(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $user = $this->getUser();

        $data['primary_role'] = $user->primaryRole()?->value;
        $data['is_media_cell'] = $user->isMediaCell();
        $data['email_verified'] = $user->hasVerifiedEmail();

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $primaryRole = Role::tryFrom((string) ($data['primary_role'] ?? '')) ?? $record->primaryRole();
        $isMediaCell = (bool) ($data['is_media_cell'] ?? $record->isMediaCell());
        $isEmailVerified = (bool) ($data['email_verified'] ?? $record->hasVerifiedEmail());

        unset($data['primary_role'], $data['is_media_cell'], $data['email_verified'], $data['status'], $data['password']);

        $record->update($data);

        if ($primaryRole !== null) {
            $actor = Filament::auth()->user();

            app(AccountAccess::class)->apply($record, $primaryRole, $isMediaCell, $isEmailVerified, $actor instanceof User ? $actor : null);
        }

        return $record;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    protected function getUser(): User
    {
        /** @var User $user */
        $user = $this->getRecord();

        return $user;
    }
}

<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Enums\Role;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Users\Actions\GraduateAction;
use App\Filament\Admin\Resources\Users\Actions\RevertGraduationAction;
use App\Filament\Admin\Resources\Users\Actions\UserActions;
use App\Filament\Admin\Resources\Users\Schemas\UserForm;
use App\Filament\Admin\Resources\Users\Support\AccountAccess;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use App\Models\UserProfile;
use App\Rules\ProfileFields;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Model;

/**
 * Editing an account. Roles and e-mail verification go through AccountAccess (audited); the status is
 * read-only here and changes through the account actions of the member page. The save runs in one
 * database transaction, so a refused role change (AccountAccess) leaves the account untouched.
 *
 * Institution (contract §7.2, D7, D17): only a national administrator moves a member to another institution. The
 * move is made before the profile and the causes are saved (beforeSave), so they are saved with the faculty,
 * department and causes chosen for the new institution instead of being cleared by the move afterwards. Giving the
 * `admin` role removes the institution, and that save runs unrestricted (a national administrator's profile has no
 * institution, whatever institution the actor is viewing). Partner accounts keep their role and null institution.
 */
class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    #[Exposed]
    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        if ($this->targetInstitutionId() !== null || ! $this->changesInstitutionManagedByNationalAdministrator()) {
            parent::save($shouldRedirect, $shouldSendSavedNotification);

            return;
        }

        CurrentInstitution::instance()->runUnrestricted(function () use ($shouldRedirect, $shouldSendSavedNotification): void {
            parent::save($shouldRedirect, $shouldSendSavedNotification);
        });
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            GraduateAction::make(),
            RevertGraduationAction::make(),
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
     * Moves the member before the relationships (profile, causes) are saved. The form was validated against the
     * chosen institution (faculty, department and cause options, per-institution unique numbers).
     */
    protected function beforeSave(): void
    {
        if (! $this->changesInstitutionManagedByNationalAdministrator()) {
            return;
        }

        $user = $this->getUser();
        $target = $this->targetInstitutionId();

        if ($user->institution_id === $target) {
            return;
        }

        $this->releaseChangedIdentifiers($user);

        $user->update(['institution_id' => $target]);
    }

    /**
     * Student and employee numbers are unique per institution. The form validated its new numbers against the target
     * institution, but the move copies the institution to the profile before the profile is saved: a number about to
     * be replaced is cleared first, so the old number never meets the target institution's numbers.
     */
    protected function releaseChangedIdentifiers(User $user): void
    {
        $profile = UserProfile::withoutInstitutionScope()->where('user_id', $user->getKey())->first();
        $state = $this->data['profile'] ?? [];

        if (! $profile instanceof UserProfile || ! is_array($state)) {
            return;
        }

        $released = [];

        foreach (['student_id', 'employee_id'] as $column) {
            if (array_key_exists($column, $state) && $profile->{$column} !== ProfileFields::normalizeIdentifier($state[$column])) {
                $released[$column] = null;
            }
        }

        if ($released !== []) {
            UserProfile::withoutInstitutionScope()->whereKey($profile->getKey())->update($released);
        }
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

        unset($data['primary_role'], $data['is_media_cell'], $data['email_verified'], $data['status'], $data['password'], $data['institution_id']);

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

    /**
     * Only national administrators choose a member's institution, and never a partner's.
     */
    protected function changesInstitutionManagedByNationalAdministrator(): bool
    {
        return InstitutionFields::actorIsNational() && ! $this->getUser()->isPartner();
    }

    /**
     * The institution the member gets: none when the primary role becomes (or stays) `admin`, else the chosen one.
     * Only meaningful when changesInstitutionManagedByNationalAdministrator() is true.
     */
    protected function targetInstitutionId(): ?int
    {
        $role = UserForm::roleFromState($this->data['primary_role'] ?? null) ?? $this->getUser()->primaryRole();

        if ($role === Role::Admin) {
            return null;
        }

        return InstitutionFields::resolve($this->data['institution_id'] ?? null);
    }
}

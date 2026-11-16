<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Users\Schemas\UserForm;
use App\Filament\Admin\Resources\Users\Support\AccountAccess;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Components\Attributes\Exposed;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Creating an account. When no password is typed, a random one is set and the member receives a link
 * to choose their own, so administrators never need to know members' passwords.
 *
 * The account, its roles, profile and causes are written in one database transaction: a refused role
 * (AccountAccess) or any other failure leaves no half-created account, and the link is only sent once
 * the account is committed.
 *
 * Institution (contract §7.2): a national administrator chooses it; everyone else creates members in their own
 * institution (BelongsToInstitution fills it). A national administrator account has no institution (D17), so its
 * creation runs unrestricted: otherwise a national administrator viewing one institution would give that
 * institution to the new account's profile.
 */
class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected bool $sendsPasswordSetupLink = false;

    #[Exposed]
    public function create(bool $another = false): void
    {
        if (! $this->createsNationalAdministrator()) {
            parent::create($another);

            return;
        }

        CurrentInstitution::instance()->runUnrestricted(function () use ($another): void {
            parent::create($another);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $primaryRole = Role::from((string) $data['primary_role']);
        $isMediaCell = (bool) ($data['is_media_cell'] ?? false);
        $isEmailVerified = (bool) ($data['email_verified'] ?? false);

        unset($data['primary_role'], $data['is_media_cell'], $data['email_verified']);

        if (! InstitutionFields::actorIsNational()) {
            unset($data['institution_id']);
        } elseif ($primaryRole === Role::Admin) {
            $data['institution_id'] = null;
        }

        if (blank($data['password'] ?? null)) {
            $data['password'] = Str::password(32);
            $this->sendsPasswordSetupLink = true;
        }

        $actor = Filament::auth()->user();
        $status = $data['status'] instanceof AccountStatus ? $data['status'] : AccountStatus::from((string) $data['status']);

        $data['status_changed_at'] = now();

        if ($status === AccountStatus::Active) {
            $data['approved_at'] = now();
            $data['approved_by'] = $actor?->getAuthIdentifier();
        }

        $user = User::query()->create($data);

        app(AccountAccess::class)->apply($user, $primaryRole, $isMediaCell, $isEmailVerified, $actor instanceof User ? $actor : null);

        return $user;
    }

    protected function afterCreate(): void
    {
        $user = $this->getRecord();

        if ($this->sendsPasswordSetupLink && $user instanceof User) {
            DB::afterCommit(fn () => Password::broker()->sendResetLink(['email' => $user->email]));
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return $this->sendsPasswordSetupLink
            ? __('admin.users.notifications.created_with_link')
            : __('admin.users.notifications.created');
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * A national administrator creating another national administrator.
     */
    protected function createsNationalAdministrator(): bool
    {
        return InstitutionFields::actorIsNational()
            && UserForm::roleFromState($this->data['primary_role'] ?? null) === Role::Admin;
    }
}

<?php

namespace App\Filament\Admin\Resources\Users\Support;

use App\Enums\Role;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;

/**
 * Applies the access settings of the user form: exactly one primary role, the optional media-cell role
 * and email verification. Roles that are not ASR system roles (e.g. created later in the role editor)
 * are kept. Changes are written to the audit trail as one `access_updated` entry, because role and
 * verification changes are not covered by the model's own activity log.
 *
 * Server-side role rules (contract §5.3, D3, D23), whatever the form sent:
 * - the actor must be allowed to manage the member's account (User::canManageAccountOf());
 * - only national administrators grant or remove the `admin` and `institution_admin` roles and the auxiliary
 *   `media_cell` role: for anyone else the media-cell membership is kept as it is;
 * - the `partner` role is only given by the approval of a partner application, and a partner account keeps it;
 * - national administrators have no institution (D17): granting the `admin` role removes the member's institution.
 *
 * The form offers the same rules (UserForm).
 */
class AccountAccess
{
    public const string EVENT = 'access_updated';

    /**
     * Roles only national administrators grant or remove.
     *
     * @var list<Role>
     */
    public const array ADMINISTRATOR_ROLES = [Role::Admin, Role::InstitutionAdmin];

    /**
     * Whether the actor may grant or remove the administrator roles and the media cell: national administrators only.
     */
    public static function canManageAdministratorRoles(?User $actor): bool
    {
        return $actor?->canAccessAllInstitutions() ?? false;
    }

    /**
     * Primary roles the actor may give in the user form: national administrators give every primary role except
     * `partner`; everyone else gives teacher and student.
     *
     * @return list<Role>
     */
    public static function assignableRoles(?User $actor): array
    {
        $roles = static::canManageAdministratorRoles($actor)
            ? [Role::Admin, Role::InstitutionAdmin, Role::Teacher, Role::Student]
            : [Role::Teacher, Role::Student];

        return array_values(array_filter(Role::primary(), fn (Role $role): bool => in_array($role, $roles, true)));
    }

    public function apply(User $member, Role $primaryRole, bool $isMediaCell, bool $isEmailVerified, ?User $actor = null): void
    {
        $isNational = static::canManageAdministratorRoles($actor);

        abort_if($actor !== null && ! $actor->canManageAccountOf($member), 403);

        foreach (self::ADMINISTRATOR_ROLES as $role) {
            abort_if(($primaryRole === $role) !== $member->hasRole($role) && ! $isNational, 403);
        }

        abort_if(($primaryRole === Role::Partner) !== $member->isPartner(), 403);

        if (! $isNational) {
            $isMediaCell = $member->isMediaCell();
        }

        if ($primaryRole === Role::Admin && $member->institution_id !== null) {
            CurrentInstitution::instance()->runUnrestricted(fn (): bool => $member->update(['institution_id' => null]));
        }

        $previousRoles = $this->roleNames($member);
        $wasEmailVerified = $member->hasVerifiedEmail();

        $systemRoles = array_filter([$primaryRole, $isMediaCell ? Role::MediaCell : null]);
        $customRoles = array_values(array_diff($previousRoles, Role::values()));

        $member->syncRoles([
            ...array_map(static fn (Role $role): string => $role->value, $systemRoles),
            ...$customRoles,
        ]);

        if ($isEmailVerified !== $wasEmailVerified) {
            $member->forceFill(['email_verified_at' => $isEmailVerified ? now() : null])->save();
        }

        $currentRoles = $this->roleNames($member);

        $attributes = [];
        $old = [];

        if ($currentRoles !== $previousRoles) {
            $attributes['roles'] = $currentRoles;
            $old['roles'] = $previousRoles;
        }

        if ($isEmailVerified !== $wasEmailVerified) {
            $attributes['email_verified'] = $isEmailVerified;
            $old['email_verified'] = $wasEmailVerified;
        }

        if ($attributes === []) {
            return;
        }

        activity()
            ->performedOn($member)
            ->causedBy($actor)
            ->event(self::EVENT)
            ->withChanges(['attributes' => $attributes, 'old' => $old])
            ->log(self::EVENT);
    }

    /**
     * Sorted role names, so that comparisons ignore the assignment order.
     *
     * @return list<string>
     */
    protected function roleNames(User $member): array
    {
        $member->unsetRelation('roles');

        /** @var list<string> $names */
        $names = $member->getRoleNames()->map(static fn (mixed $name): string => (string) $name)->sort()->values()->all();

        return $names;
    }
}

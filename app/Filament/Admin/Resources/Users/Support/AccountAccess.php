<?php

namespace App\Filament\Admin\Resources\Users\Support;

use App\Enums\Role;
use App\Models\User;

/**
 * Applies the access settings of the user form: exactly one primary role, the optional media-cell role
 * and email verification. Roles that are not ASR system roles (e.g. created later in the role editor)
 * are kept. Changes are written to the audit trail as one `access_updated` entry, because role and
 * verification changes are not covered by the model's own activity log.
 *
 * Only administrators grant or remove the admin role (spec §3 and §5.12): a member who was given
 * Create:User or Update:User in the role editor can manage accounts, but cannot make anyone an
 * administrator or demote one. The form offers the same rule (UserForm), and it is enforced again here.
 */
class AccountAccess
{
    public const string EVENT = 'access_updated';

    public static function canManageAdminRole(?User $actor): bool
    {
        return $actor?->isAdmin() ?? false;
    }

    public function apply(User $member, Role $primaryRole, bool $isMediaCell, bool $isEmailVerified, ?User $actor = null): void
    {
        $changesAdminRole = ($primaryRole === Role::Admin) !== $member->isAdmin();

        abort_if($changesAdminRole && ! static::canManageAdminRole($actor), 403);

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

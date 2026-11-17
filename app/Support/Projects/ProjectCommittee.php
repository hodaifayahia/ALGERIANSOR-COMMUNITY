<?php

namespace App\Support\Projects;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

/**
 * Committee recipients (Phase 7 contract §6, ADR P7-J): the active members of the institution holding the permission
 * (institution administrators), or the national administrators holding it when the institution has none.
 */
final class ProjectCommittee
{
    /**
     * @return Builder<User>
     */
    public function for(int $institutionId, string $permission): Builder
    {
        try {
            $local = User::withoutInstitutionScope()
                ->permission($permission)
                ->active()
                ->where('users.institution_id', $institutionId);

            if ($local->clone()->exists()) {
                return $local;
            }

            return User::withoutInstitutionScope()
                ->role(Role::Admin->value)
                ->permission($permission)
                ->permission('Access:AllInstitutions')
                ->active();
        } catch (PermissionDoesNotExist) {
            return User::withoutInstitutionScope()->whereRaw('1 = 0');
        }
    }
}

<?php

namespace Database\Seeders;

use App\Enums\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Applies config/asr-permissions.php: creates every permission and role, then syncs each role to its
 * permission list. The admin role is synced with every permission of the guard. Idempotent; clears
 * the permission cache before and after.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $guard = (string) config('asr-permissions.guard', 'web');

        /** @var list<string> $permissions */
        $permissions = config('asr-permissions.permissions', []);

        /** @var array<string, list<string>> $roles */
        $roles = config('asr-permissions.roles', []);

        $this->createMissingPermissions($permissions, $guard);
        $registrar->forgetCachedPermissions();

        foreach ($roles as $roleName => $rolePermissions) {
            /** @var RoleModel $role */
            $role = RoleModel::findOrCreate($roleName, $guard);

            $role->syncPermissions(
                $roleName === Role::Admin->value
                    ? Permission::query()->where('guard_name', $guard)->get()
                    : $rolePermissions
            );
        }

        $registrar->forgetCachedPermissions();
    }

    /**
     * One insert for all missing permissions (this seeder runs before every feature test).
     *
     * @param  list<string>  $permissions
     */
    protected function createMissingPermissions(array $permissions, string $guard): void
    {
        $existing = Permission::query()->where('guard_name', $guard)->pluck('name')->all();
        $missing = array_values(array_diff(array_unique($permissions), $existing));

        if ($missing === []) {
            return;
        }

        $now = now();

        Permission::query()->insert(array_map(fn (string $name): array => [
            'name' => $name,
            'guard_name' => $guard,
            'created_at' => $now,
            'updated_at' => $now,
        ], $missing));
    }
}

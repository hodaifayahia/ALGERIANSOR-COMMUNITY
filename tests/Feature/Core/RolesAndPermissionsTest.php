<?php

use App\Enums\Role;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use App\Policies\ActivityPolicy;
use App\Policies\CausePolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\FacultyPolicy;
use App\Policies\RolePolicy;
use App\Policies\UserPolicy;
use App\Policies\UserProfilePolicy;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Gate;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role as RoleModel;

test('the config lists every permission once and maps every role to known permissions', function (): void {
    $permissions = config('asr-permissions.permissions');
    $groups = config('asr-permissions.groups');

    expect($permissions)->toBe(array_values(array_unique($permissions)))
        ->and($permissions)->toBe(array_merge(...array_values($groups)))
        ->and(array_keys(config('asr-permissions.roles')))->toBe(Role::values());

    foreach ($permissions as $permission) {
        expect($permission)->toMatch('/^[A-Z][A-Za-z]+:[A-Z][A-Za-z]+$/');
    }

    foreach (config('asr-permissions.roles') as $rolePermissions) {
        expect(array_diff($rolePermissions, $permissions))->toBe([]);
    }
});

test('the config covers the Phase 1 permissions', function (): void {
    $permissions = config('asr-permissions.permissions');

    foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete', 'Restore', 'ForceDelete', 'DeleteAny', 'RestoreAny', 'ForceDeleteAny'] as $action) {
        expect($permissions)->toContain("{$action}:User");
    }

    foreach (['Faculty', 'Department', 'Cause'] as $subject) {
        foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny'] as $action) {
            expect($permissions)->toContain("{$action}:{$subject}");
        }
    }

    foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete'] as $action) {
        expect($permissions)->toContain("{$action}:Role");
    }

    expect($permissions)->toContain(
        'ViewAny:Activity',
        'View:Activity',
        'View:ManageGeneralSettings',
        'View:ManageBrandingSettings',
        'View:ManageHomepageSettings',
        'View:ManageRegistrationSettings',
        'View:ManageFeatureSettings',
        'Approve:User',
        'Impersonate:User',
        'Access:AdminPanel',
    );
});

test('Shield custom permissions and super admin follow the ASR config', function (): void {
    expect(array_diff(array_keys(config('filament-shield.custom_permissions')), config('asr-permissions.permissions')))->toBe([])
        ->and(config('filament-shield.super_admin.name'))->toBe(Role::Admin->value)
        ->and(config('filament-shield.super_admin.define_via_gate'))->toBeFalse()
        ->and(config('filament-shield.panel_user.enabled'))->toBeFalse()
        ->and(config('filament-shield.policies.generate'))->toBeFalse()
        ->and(config('filament-shield.discovery'))->each->toBeTrue();
});

test('the seeder gives the admin every permission and the other roles their lists', function (): void {
    expect(Permission::query()->count())->toBe(count(config('asr-permissions.permissions')))
        ->and(RoleModel::findByName(Role::Admin->value)->permissions)->toHaveCount(Permission::query()->count())
        ->and(RoleModel::findByName(Role::MediaCell->value)->permissions->pluck('name')->all())->toBe(['Access:AdminPanel'])
        ->and(RoleModel::findByName(Role::Teacher->value)->permissions)->toBeEmpty()
        ->and(RoleModel::findByName(Role::Student->value)->permissions)->toBeEmpty();
});

test('the seeder is idempotent and repairs drifted roles', function (): void {
    RoleModel::findByName(Role::Teacher->value)->givePermissionTo('ViewAny:User');
    RoleModel::findByName(Role::Admin->value)->revokePermissionTo('Delete:User');
    Permission::findOrCreate('View:CustomWidget', 'web');

    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(RoleModel::query()->count())->toBe(count(Role::cases()))
        ->and(Permission::query()->where('name', 'ViewAny:User')->count())->toBe(1)
        ->and(RoleModel::findByName(Role::Teacher->value)->permissions)->toBeEmpty()
        ->and(RoleModel::findByName(Role::Admin->value)->hasPermissionTo('Delete:User'))->toBeTrue()
        ->and(RoleModel::findByName(Role::Admin->value)->hasPermissionTo('View:CustomWidget'))->toBeTrue();
});

test('permission checks see the seeded roles immediately', function (): void {
    $admin = createUser(Role::Admin);

    expect($admin->checkPermissionTo('Approve:User'))->toBeTrue()
        ->and($admin->checkPermissionTo('Unknown:Permission'))->toBeFalse()
        ->and(createUser(Role::Teacher)->checkPermissionTo('ViewAny:User'))->toBeFalse();
});

test('policies are registered for every Phase 1 model', function (string $model, string $policy): void {
    expect(Gate::getPolicyFor($model))->toBeInstanceOf($policy);
})->with([
    'user' => [User::class, UserPolicy::class],
    'user profile' => [UserProfile::class, UserProfilePolicy::class],
    'faculty' => [Faculty::class, FacultyPolicy::class],
    'department' => [Department::class, DepartmentPolicy::class],
    'cause' => [Cause::class, CausePolicy::class],
    'Shield role' => [RoleModel::class, RolePolicy::class],
    'activity' => [Activity::class, ActivityPolicy::class],
]);

<?php

/*
|--------------------------------------------------------------------------
| Roles & permissions — single source of truth
|--------------------------------------------------------------------------
|
| Permission names follow Filament Shield's "{Action}:{Subject}" format
| (PascalCase, ":" separator). RolesAndPermissionsSeeder creates every
| permission listed here and syncs each role to its list (idempotent), and
| `php artisan asr:permissions-matrix` renders docs/permissions.md from it.
|
| Policies check these names with checkPermissionTo() and add business rules
| (see app/Policies). There is no Gate::before bypass: the admin role simply
| holds every permission explicitly, so business rules apply to admins too.
|
*/

$groups = [

    // Members. Users are soft-deleted, so restore / force delete apply.
    'users' => [
        'ViewAny:User',
        'View:User',
        'Create:User',
        'Update:User',
        'Delete:User',
        'Restore:User',
        'ForceDelete:User',
        'DeleteAny:User',
        'RestoreAny:User',
        'ForceDeleteAny:User',
        'Approve:User',
        'Impersonate:User',
    ],

    // Faculties, departments and causes are not soft-deleted: no restore / force delete.
    'faculties' => [
        'ViewAny:Faculty',
        'View:Faculty',
        'Create:Faculty',
        'Update:Faculty',
        'Delete:Faculty',
        'DeleteAny:Faculty',
    ],

    'departments' => [
        'ViewAny:Department',
        'View:Department',
        'Create:Department',
        'Update:Department',
        'Delete:Department',
        'DeleteAny:Department',
    ],

    'causes' => [
        'ViewAny:Cause',
        'View:Cause',
        'Create:Cause',
        'Update:Cause',
        'Delete:Cause',
        'DeleteAny:Cause',
    ],

    // Shield's role resource (Spatie\Permission\Models\Role).
    'roles' => [
        'ViewAny:Role',
        'View:Role',
        'Create:Role',
        'Update:Role',
        'Delete:Role',
    ],

    // Audit trail (Spatie\Activitylog\Models\Activity) — read-only.
    'activity' => [
        'ViewAny:Activity',
        'View:Activity',
    ],

    // Settings pages (App\Filament\Admin\Pages\Settings\*), Shield page permission format.
    'settings' => [
        'View:ManageGeneralSettings',
        'View:ManageBrandingSettings',
        'View:ManageHomepageSettings',
        'View:ManageRegistrationSettings',
        'View:ManageFeatureSettings',
    ],

    // Panel access.
    'panels' => [
        'Access:AdminPanel',
    ],

];

$permissions = array_values(array_merge(...array_values($groups)));

return [

    /*
     * Guard the permissions and roles are created for.
     */
    'guard' => 'web',

    /*
     * Permission names grouped by subject (used by the permissions matrix).
     */
    'groups' => $groups,

    /*
     * Every permission name.
     */
    'permissions' => $permissions,

    /*
     * Role => permission names. The seeder syncs each role to exactly this list.
     */
    'roles' => [

        // The admin role holds every permission (the seeder syncs Permission::all()).
        'admin' => $permissions,

        // Phase 1: teachers and students only use their own profile, security, privacy and onboarding
        // pages in their panel. Those are guarded by panel access and ownership, so they need no permission.
        'teacher' => [],

        'student' => [],

        // Auxiliary role: may enter the admin panel; content permissions (news, albums…) arrive in Phase 8.
        'media_cell' => [
            'Access:AdminPanel',
        ],

    ],

];

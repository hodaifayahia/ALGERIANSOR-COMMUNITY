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
        'Graduate:User',
    ],

    // Institutions (ADR-041/042). Not soft-deleted. Access:AllInstitutions = national scope, effective only on the
    // admin role (User::canAccessAllInstitutions()).
    'institutions' => [
        'ViewAny:Institution',
        'View:Institution',
        'Create:Institution',
        'Update:Institution',
        'Delete:Institution',
        'Access:AllInstitutions',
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

    // Partner organisations (ADR-044), soft-deleted. Partners update their own organisation only (policy).
    'organizations' => [
        'ViewAny:Organization',
        'View:Organization',
        'Create:Organization',
        'Update:Organization',
        'Delete:Organization',
        'Restore:Organization',
        'ForceDelete:Organization',
        'DeleteAny:Organization',
    ],

    // "Become a partner" applications, soft-deleted. Approve:PartnerApplication approves and rejects.
    'partner_applications' => [
        'ViewAny:PartnerApplication',
        'View:PartnerApplication',
        'Update:PartnerApplication',
        'Delete:PartnerApplication',
        'Restore:PartnerApplication',
        'ForceDelete:PartnerApplication',
        'Approve:PartnerApplication',
    ],

    // Shield's role resource (Spatie\Permission\Models\Role).
    'roles' => [
        'ViewAny:Role',
        'View:Role',
        'Create:Role',
        'Update:Role',
        'Delete:Role',
    ],

    // Audit trail (App\Models\Activity) — read-only.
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

        // The admin role holds every permission (the seeder syncs Permission::all()), so it is national
        // (Access:AllInstitutions).
        'admin' => $permissions,

        // Administrators of one institution (ADR-042): members, academic structure and audit trail of their
        // institution only (policies + scope). No settings, roles or partner-application permission.
        'institution_admin' => [
            'ViewAny:User',
            'View:User',
            'Create:User',
            'Update:User',
            'Delete:User',
            'Restore:User',
            'DeleteAny:User',
            'RestoreAny:User',
            'Approve:User',
            'Impersonate:User',
            'Graduate:User',
            'ViewAny:Institution',
            'View:Institution',
            'Update:Institution',
            'ViewAny:Faculty',
            'View:Faculty',
            'Create:Faculty',
            'Update:Faculty',
            'Delete:Faculty',
            'DeleteAny:Faculty',
            'ViewAny:Department',
            'View:Department',
            'Create:Department',
            'Update:Department',
            'Delete:Department',
            'DeleteAny:Department',
            'ViewAny:Cause',
            'View:Cause',
            'Create:Cause',
            'Update:Cause',
            'Delete:Cause',
            'DeleteAny:Cause',
            'ViewAny:Organization',
            'View:Organization',
            'ViewAny:Activity',
            'View:Activity',
        ],

        // Phase 1: teachers and students only use their own profile, security, privacy and onboarding
        // pages in their panel. Those are guarded by panel access and ownership, so they need no permission.
        'teacher' => [],

        'student' => [],

        // Partner organisations' accounts (ADR-044): their own organisation only (OrganizationPolicy).
        'partner' => [
            'View:Organization',
            'Update:Organization',
        ],

        // Auxiliary role: may enter the admin panel; content permissions (news, albums…) arrive in Phase 8.
        'media_cell' => [
            'Access:AdminPanel',
        ],

    ],

];

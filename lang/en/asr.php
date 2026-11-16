<?php

return [

    'name' => 'Algerian Social Responsibility Platform',
    'short_name' => 'ASR',
    'tagline' => 'Learn it, live it, prove it',
    'program' => 'Algerian Social Responsibility programme',
    'university' => 'University of Ghardaïa',
    'community' => 'ALGERIANSOR COMMUNITY',
    'partnership' => 'A partnership between the University of Ghardaïa and ALGERIANSOR COMMUNITY',

    /*
    | Labels of the permissions in the role editor (Filament Shield localization key).
    | Keys are permission names in snake case: "Approve:User" → approve_user.
    */
    'permission_labels' => [
        'view' => 'View details',
        'view_any' => 'View list',
        'create' => 'Create',
        'update' => 'Edit',
        'delete' => 'Delete',
        'restore' => 'Restore',
        'force_delete' => 'Delete permanently',
        'delete_any' => 'Bulk delete',
        'restore_any' => 'Bulk restore',
        'force_delete_any' => 'Bulk delete permanently',
        'reorder' => 'Reorder',
        'replicate' => 'Duplicate',
        'approve_user' => 'Approve pending accounts',
        'impersonate_user' => 'Sign in as a member (support)',
        'access_admin_panel' => 'Access the admin panel',
        'view_manage_general_settings' => 'General settings',
        'view_manage_branding_settings' => 'Branding settings',
        'view_manage_homepage_settings' => 'Homepage settings',
        'view_manage_registration_settings' => 'Registration settings',
        'view_manage_feature_settings' => 'Module toggles',
    ],

    /*
    | Messages shown when the panel access checks redirect a member.
    */
    'access' => [
        'suspended' => 'Your account is suspended, so you cannot access the platform for now. For any questions, contact the programme administration.',
        'rejected' => 'Your request to join the platform was not approved. For any questions, contact the programme administration.',
        'unavailable' => 'This account is no longer available. If you think this is a mistake, contact the programme administration.',
        'wrong_panel' => 'That area is not available to your account, so we brought you back to your own space.',
        'two_factor_required' => 'Administrators must turn on two-factor authentication before using the admin panel.',
        'onboarding_required' => 'Finish setting up your account first to reach the rest of the platform.',
    ],

    /*
    | Shield's role editor: the system roles (App\Enums\Role) keep their name and guard.
    */
    'roles' => [
        'system_role_locked' => 'This is a system role: its name and guard name cannot be changed.',
    ],

];

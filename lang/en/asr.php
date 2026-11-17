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
        'graduate_user' => 'Record graduations (alumni)',
        'access_all_institutions' => 'Every institution (national scope)',
        'approve_partner_application' => 'Approve or reject partner applications',
        'view_manage_general_settings' => 'General settings',
        'view_manage_branding_settings' => 'Branding settings',
        'view_manage_registration_settings' => 'Registration settings',
        'view_manage_feature_settings' => 'Module toggles',
        'view_manage_company_profile_settings' => 'Company profile',
        'view_manage_public_site_settings' => 'Public site settings',
        'view_conversion_funnel' => 'Conversion funnel report',
        'view_insights' => 'Admin dashboard insights',
        'view_reports' => 'Reports and exports',
        'approve_testimonial' => 'Approve or reject testimonials',
        'view_consent_testimonial' => 'See and download testimonial consent documents',
        'export_newsletter_subscriber' => 'Export the newsletter mailing list',
        'resolve_content_report' => 'Resolve community reports',
        'moderate_post' => 'Moderate community posts and comments',
        'view_manage_community_settings' => 'Community settings',
        'view_manage_messaging_settings' => 'Messaging settings',
        'view_manage_project_settings' => 'Project settings',
        'view_any_talent_profile' => 'Browse the talent directory',
        'update_talent_profile' => 'Hide or show talent profiles',
        'send_newsletter_issue' => 'Send newsletter issues',
        'award_badge' => 'Award and revoke badges manually',
        'revoke_certificate' => 'Revoke certificates',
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
        'no_institution' => 'Your account does not belong to any institution, so contact the programme administration.',
        'organization_inactive' => 'The partner organisation linked to your account is not active for now. For any questions, contact the platform administration.',
        'institution_locked' => 'This faculty has departments or members, so it cannot move to another institution.',
        'department_institution_locked' => 'A department cannot move to another institution. Create it in that institution instead.',
        'department_faculty_locked' => 'This department has members, so it cannot move to another faculty.',
        'invitation_invalid' => 'This invitation link is no longer valid (already used, expired or replaced by a newer one). Ask the platform administration for a new invitation, or use “Forgot password” if you have already set your password.',
        'other_institution' => 'This action concerns an institution other than yours.',
    ],

    /*
    | Shield's role editor: the system roles (App\Enums\Role) keep their name and guard.
    */
    'roles' => [
        'system_role_locked' => 'This is a system role: its name and guard name cannot be changed.',
    ],

];

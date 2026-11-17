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

    // Public site content (Phase 3), platform-level: pages and sections (seeded, never created or deleted), site
    // images, FAQ, testimonials (soft-deleted; Approve and the private consent document are separate permissions),
    // team, media mentions and APK releases.
    'website' => [
        'ViewAny:PublicPage',
        'View:PublicPage',
        'Update:PublicPage',
        'ViewAny:SiteImage',
        'View:SiteImage',
        'Update:SiteImage',
        'ViewAny:FaqItem',
        'View:FaqItem',
        'Create:FaqItem',
        'Update:FaqItem',
        'Delete:FaqItem',
        'DeleteAny:FaqItem',
        'ViewAny:Testimonial',
        'View:Testimonial',
        'Create:Testimonial',
        'Update:Testimonial',
        'Delete:Testimonial',
        'Restore:Testimonial',
        'ForceDelete:Testimonial',
        'DeleteAny:Testimonial',
        'RestoreAny:Testimonial',
        'ForceDeleteAny:Testimonial',
        'Approve:Testimonial',
        'ViewConsent:Testimonial',
        'ViewAny:TeamMember',
        'View:TeamMember',
        'Create:TeamMember',
        'Update:TeamMember',
        'Delete:TeamMember',
        'DeleteAny:TeamMember',
        'ViewAny:MediaMention',
        'View:MediaMention',
        'Create:MediaMention',
        'Update:MediaMention',
        'Delete:MediaMention',
        'DeleteAny:MediaMention',
        'ViewAny:AppRelease',
        'View:AppRelease',
        'Create:AppRelease',
        'Update:AppRelease',
        'Delete:AppRelease',
    ],

    // Public contact messages (soft-deleted) and newsletter addresses (Phase 3): platform-level personal data.
    'engagement' => [
        'ViewAny:ContactMessage',
        'View:ContactMessage',
        'Update:ContactMessage',
        'Delete:ContactMessage',
        'Restore:ContactMessage',
        'ForceDelete:ContactMessage',
        'DeleteAny:ContactMessage',
        'RestoreAny:ContactMessage',
        'ForceDeleteAny:ContactMessage',
        'ViewAny:NewsletterSubscriber',
        'View:NewsletterSubscriber',
        'Delete:NewsletterSubscriber',
        'DeleteAny:NewsletterSubscriber',
        'Export:NewsletterSubscriber',
    ],

    // Community (Phase 4, ADR P4-C): administrative abilities only. Spaces are soft-deleted; Moderate:Post moderates
    // posts and comments of any space of the administrator's institution; Resolve:ContentReport resolves the queue.
    // Teachers and students act through rule-based member abilities (membership + space role), never permissions.
    'community' => [
        'ViewAny:Space',
        'View:Space',
        'Create:Space',
        'Update:Space',
        'Delete:Space',
        'Restore:Space',
        'ForceDelete:Space',
        'DeleteAny:Space',
        'ViewAny:ContentReport',
        'View:ContentReport',
        'Resolve:ContentReport',
        'Moderate:Post',
        'View:ManageCommunitySettings',
    ],

    // Communication (Phases 5-6, ADR P56-B): announcements (soft-deleted) and the platform-level messaging settings
    // page. Teachers write announcements to the spaces they moderate through rule-based abilities, never permissions;
    // messaging itself needs no permission (MessagingAccess rules).
    'communication' => [
        'ViewAny:Announcement',
        'View:Announcement',
        'Create:Announcement',
        'Update:Announcement',
        'Delete:Announcement',
        'Restore:Announcement',
        'ForceDelete:Announcement',
        'DeleteAny:Announcement',
        'View:ManageMessagingSettings',
    ],

    // Activities (Phases 5-6): events and volunteering initiatives (soft-deleted). Teachers organise their own events
    // and supervise their own initiatives through rule-based abilities.
    'activities' => [
        'ViewAny:Event',
        'View:Event',
        'Create:Event',
        'Update:Event',
        'Delete:Event',
        'Restore:Event',
        'ForceDelete:Event',
        'DeleteAny:Event',
        'ViewAny:Initiative',
        'View:Initiative',
        'Create:Initiative',
        'Update:Initiative',
        'Delete:Initiative',
        'Restore:Initiative',
        'ForceDelete:Initiative',
        'DeleteAny:Initiative',
    ],

    // Projects (Phase 7, ADR P7-B): SRFP projects, MFI incubator journeys and pitch days (soft-deleted) for the
    // committee, and the platform-level project settings page. Leads, members, reviewers, mentors and jurors act
    // through rule-based abilities, never permissions.
    'projects' => [
        'ViewAny:Project',
        'View:Project',
        'Create:Project',
        'Update:Project',
        'Delete:Project',
        'Restore:Project',
        'ForceDelete:Project',
        'DeleteAny:Project',
        'ViewAny:MfiJourney',
        'View:MfiJourney',
        'Create:MfiJourney',
        'Update:MfiJourney',
        'Delete:MfiJourney',
        'Restore:MfiJourney',
        'ForceDelete:MfiJourney',
        'DeleteAny:MfiJourney',
        'ViewAny:PitchDay',
        'View:PitchDay',
        'Create:PitchDay',
        'Update:PitchDay',
        'Delete:PitchDay',
        'Restore:PitchDay',
        'ForceDelete:PitchDay',
        'DeleteAny:PitchDay',
        'View:ManageProjectSettings',
    ],

    // Talents (Phase 8, ADR P8-B/P8-C): the directory for administrators and hiding profiles. Students own their
    // profile and members read the directory through rule-based abilities.
    'talents' => [
        'ViewAny:TalentProfile',
        'Update:TalentProfile',
    ],

    // Agreements registry (Phase 8, ADR P8-D), platform-level and soft-deleted. Partners read their own
    // organisation's agreements through rules.
    'partnerships' => [
        'ViewAny:Agreement',
        'View:Agreement',
        'Create:Agreement',
        'Update:Agreement',
        'Delete:Agreement',
        'Restore:Agreement',
        'ForceDelete:Agreement',
        'DeleteAny:Agreement',
    ],

    // News (soft-deleted) and newsletter issues (Phase 8, ADR P8-F/P8-G), platform-level.
    'news' => [
        'ViewAny:NewsPost',
        'View:NewsPost',
        'Create:NewsPost',
        'Update:NewsPost',
        'Delete:NewsPost',
        'Restore:NewsPost',
        'ForceDelete:NewsPost',
        'DeleteAny:NewsPost',
        'ViewAny:NewsletterIssue',
        'View:NewsletterIssue',
        'Create:NewsletterIssue',
        'Update:NewsletterIssue',
        'Delete:NewsletterIssue',
        'Send:NewsletterIssue',
    ],

    // Recognition (Phase 8, ADR P8-H/I/K): the badge catalogue (soft-deleted) and manual awards, the points ledger
    // (append-only, manual adjustments) and certificates (issue, revoke). Members read their own through rules.
    'recognition' => [
        'ViewAny:Badge',
        'View:Badge',
        'Create:Badge',
        'Update:Badge',
        'Delete:Badge',
        'Restore:Badge',
        'ForceDelete:Badge',
        'DeleteAny:Badge',
        'Award:Badge',
        'ViewAny:PointEntry',
        'View:PointEntry',
        'Create:PointEntry',
        'ViewAny:Certificate',
        'View:Certificate',
        'Create:Certificate',
        'Revoke:Certificate',
    ],

    // Settings pages (App\Filament\Admin\Pages\Settings\*), Shield page permission format.
    // View:ManageHomepageSettings was removed in Phase 3 (the hero moved to the section builder, ADR P3-F);
    // RolesAndPermissionsSeeder deletes permissions that are no longer listed here.
    'settings' => [
        'View:ManageGeneralSettings',
        'View:ManageBrandingSettings',
        'View:ManageRegistrationSettings',
        'View:ManageFeatureSettings',
        'View:ManageCompanyProfileSettings',
        'View:ManagePublicSiteSettings',
    ],

    // Reports (Phase 3): the anonymous conversion funnel (counts only). Phase 9: the admin dashboard insights widgets
    // and the Reports page (exports of the institution view).
    'reports' => [
        'View:ConversionFunnel',
        'View:Insights',
        'View:Reports',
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
        // institution only (policies + scope). No settings, roles or partner-application permission, and none of
        // the Phase 3 `website`, `engagement` and `reports` groups (except the Phase 9 insights and Reports pages) nor the company profile / public site settings
        // pages: public content, contact messages and subscribers are platform-level (ADR P3-L).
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
            // Community of their institution (Phase 4): everything but the platform-level settings page.
            ...array_values(array_diff($groups['community'], ['View:ManageCommunitySettings'])),
            // Announcements, events and initiatives of their institution (Phases 5-6), without the messaging settings.
            ...array_values(array_diff($groups['communication'], ['View:ManageMessagingSettings'])),
            ...$groups['activities'],
            // Projects, incubator and pitch days of their institution (Phase 7), without the project settings.
            ...array_values(array_diff($groups['projects'], ['View:ManageProjectSettings'])),
            // Phase 8: talents of their institution, agreements linked to it (read-only), badge awards, the points
            // ledger and certificates of their institution. No news or newsletter (platform-level).
            ...$groups['talents'],
            'ViewAny:Agreement',
            'View:Agreement',
            'ViewAny:Badge',
            'View:Badge',
            'Award:Badge',
            'ViewAny:PointEntry',
            'View:PointEntry',
            'Create:PointEntry',
            'ViewAny:Certificate',
            'View:Certificate',
            'Create:Certificate',
            'Revoke:Certificate',
            // Phase 9: the insights widgets and the Reports page, for their institution only (current view scope).
            'View:Insights',
            'View:Reports',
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

        // Auxiliary role (students of any institution): may enter the admin panel and edit the public site content
        // (Phase 3), except APK releases, permanent deletion of testimonials and the private consent documents; the
        // company profile and the funnel report (counts only). No contact message or newsletter permission at all
        // (Law 18-07, minimal access: a student must not read or export the national mailing list).
        'media_cell' => [
            'Access:AdminPanel',
            ...array_values(array_diff($groups['website'], [
                'ViewAny:AppRelease',
                'View:AppRelease',
                'Create:AppRelease',
                'Update:AppRelease',
                'Delete:AppRelease',
                'ForceDelete:Testimonial',
                'ForceDeleteAny:Testimonial',
                'ViewConsent:Testimonial',
            ])),
            'View:ManageCompanyProfileSettings',
            'View:ConversionFunnel',
            // News (Phase 8): everything but permanent deletion; never the newsletter (Law 18-07).
            'ViewAny:NewsPost',
            'View:NewsPost',
            'Create:NewsPost',
            'Update:NewsPost',
            'Delete:NewsPost',
            'Restore:NewsPost',
            'DeleteAny:NewsPost',
        ],

    ],

];

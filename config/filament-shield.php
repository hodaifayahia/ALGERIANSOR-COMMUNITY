<?php

declare(strict_types=1);

use Filament\Pages\Dashboard;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;

/*
|--------------------------------------------------------------------------
| ASR notes
|--------------------------------------------------------------------------
|
| config/asr-permissions.php is the single source of truth for permission
| names and the role map; RolesAndPermissionsSeeder applies it. This file
| keeps Shield's UI and generators consistent with it:
|  - the super admin role is the ASR `admin` role, which holds every
|    permission explicitly (no Gate bypass, so policy business rules apply);
|  - policies are hand-written in app/Policies (generation disabled);
|  - the policy methods below match the Phase 1 permission list.
|
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Shield Resource
    |--------------------------------------------------------------------------
    |
    | Here you may configure the built-in role management resource. You can
    | customize the URL, choose whether to show model paths, group it under
    | a cluster, and decide which permission tabs to display.
    |
    | ASR publishes it as App\Filament\Admin\Resources\Roles\RoleResource
    | (role names in the member's language), so the plugin skips its own;
    | these settings still apply to it.
    |
    */

    'shield_resource' => [
        'slug' => 'shield/roles',
        'show_model_path' => false,
        'cluster' => null,
        'tabs' => [
            'pages' => true,
            'widgets' => true,
            'resources' => true,
            'custom_permissions' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Tenancy
    |--------------------------------------------------------------------------
    |
    | When your application supports teams, Shield will automatically detect
    | and configure the tenant model during setup. This enables tenant-scoped
    | roles and permissions throughout your application.
    |
    */

    'tenant_model' => null,

    /*
    |--------------------------------------------------------------------------
    | User Model
    |--------------------------------------------------------------------------
    |
    | This value contains the class name of your user model. This model will
    | be used for role assignments and must implement the HasRoles trait
    | provided by the Spatie\Permission package.
    |
    */

    'auth_provider_model' => 'App\\Models\\User',

    /*
    |--------------------------------------------------------------------------
    | Super Admin
    |--------------------------------------------------------------------------
    |
    | The ASR `admin` role. It is a traditional role with every permission
    | explicitly assigned (define_via_gate false): no Gate::before bypass.
    |
    */

    'super_admin' => [
        'enabled' => true,
        'name' => 'admin',
        'define_via_gate' => false,
        'intercept_gate' => 'before',
    ],

    /*
    |--------------------------------------------------------------------------
    | Panel User
    |--------------------------------------------------------------------------
    |
    | Disabled: panel access is decided by User::canAccessPanel() (role and
    | account state), not by a generic panel_user role.
    |
    */

    'panel_user' => [
        'enabled' => false,
        'name' => 'panel_user',
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Builder
    |--------------------------------------------------------------------------
    |
    | Supported formats: snake, kebab, pascal, camel, upper_snake, lower_snake
    |
    | Note: The separator must not conflict with the case format's own
    | delimiter. For example, `_` cannot be used with snake/lower_snake/
    | upper_snake, and `-` cannot be used with kebab.
    |
    */

    'permissions' => [
        'separator' => ':',
        'case' => 'pascal',
        'generate' => true,
        'format_custom_permission_keys' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | Policies are hand-written (app/Policies) and contain business rules, so
    | generation is disabled to keep `shield:generate` from overwriting them.
    | `merge` is false: a resource listed under resources.manage uses exactly
    | its own method list.
    |
    */

    'policies' => [
        'path' => app_path('Policies'),
        'merge' => false,
        'generate' => false,
        'methods' => [
            'viewAny', 'view', 'create', 'update', 'delete', 'restore',
            'forceDelete', 'deleteAny', 'restoreAny', 'forceDeleteAny',
        ],
        'single_parameter_methods' => [
            'viewAny',
            'create',
            'deleteAny',
            'forceDeleteAny',
            'restoreAny',
            'reorder',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Localization
    |--------------------------------------------------------------------------
    |
    | Enabled: permission labels are read from `asr.permission_labels` in
    | lang/{ar,fr,en}/asr.php, falling back to Shield's own translations.
    |
    */

    'localization' => [
        'enabled' => true,
        'key' => 'asr.permission_labels',
    ],

    /*
    |--------------------------------------------------------------------------
    | Resources
    |--------------------------------------------------------------------------
    |
    | Per-resource policy methods (exact lists, see policies.merge). Admin
    | resources are expected at App\Filament\Admin\Resources\<Plural>\<Model>Resource;
    | resources not listed here (users) use policies.methods.
    |
    */

    'resources' => [
        'subject' => 'model',
        'manage' => [
            'App\\Filament\\Admin\\Resources\\Roles\\RoleResource' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'App\\Filament\\Admin\\Resources\\Faculties\\FacultyResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\Departments\\DepartmentResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\Causes\\CauseResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\Activities\\ActivityResource' => ['viewAny', 'view'],
            'App\\Filament\\Admin\\Resources\\Institutions\\InstitutionResource' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'App\\Filament\\Admin\\Resources\\Organizations\\OrganizationResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\PartnerApplications\\PartnerApplicationResource' => ['viewAny', 'view', 'update', 'delete', 'restore', 'forceDelete'],
            // Public site (Phase 3).
            'App\\Filament\\Admin\\Resources\\PublicPages\\PublicPageResource' => ['viewAny', 'view', 'update'],
            'App\\Filament\\Admin\\Resources\\SiteImages\\SiteImageResource' => ['viewAny', 'view', 'update'],
            'App\\Filament\\Admin\\Resources\\FaqItems\\FaqItemResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\TeamMembers\\TeamMemberResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\MediaMentions\\MediaMentionResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\Testimonials\\TestimonialResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny', 'restoreAny', 'forceDeleteAny'],
            'App\\Filament\\Admin\\Resources\\AppReleases\\AppReleaseResource' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'App\\Filament\\Admin\\Resources\\ContactMessages\\ContactMessageResource' => ['viewAny', 'view', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny', 'restoreAny', 'forceDeleteAny'],
            'App\\Filament\\Admin\\Resources\\NewsletterSubscribers\\NewsletterSubscriberResource' => ['viewAny', 'view', 'delete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\Spaces\\SpaceResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\ContentReports\\ContentReportResource' => ['viewAny', 'view'],
            // Communication and activities (Phases 5-6), shared by /admin and /teacher (teachers: rule-based).
            'App\\Filament\\Shared\\Resources\\Announcements\\AnnouncementResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Shared\\Resources\\Events\\EventResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Shared\\Resources\\Initiatives\\InitiativeResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            // Projects and incubator committee (Phase 7); members act through rule-based shared pages.
            'App\\Filament\\Admin\\Resources\\Projects\\ProjectResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\MfiJourneys\\MfiJourneyResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\PitchDays\\PitchDayResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            // Phase 8: agreements, news and newsletter (platform-level), badges, the points ledger and certificates.
            'App\\Filament\\Admin\\Resources\\Agreements\\AgreementResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\News\\NewsPostResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\Newsletter\\NewsletterIssueResource' => ['viewAny', 'view', 'create', 'update', 'delete'],
            'App\\Filament\\Admin\\Resources\\Badges\\BadgeResource' => ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'],
            'App\\Filament\\Admin\\Resources\\PointEntries\\PointEntryResource' => ['viewAny', 'view', 'create'],
            'App\\Filament\\Admin\\Resources\\Certificates\\CertificateResource' => ['viewAny', 'view', 'create'],
        ],
        'exclude' => [
            //
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    |
    | Dashboards and the shared account pages (profile, security, privacy,
    | onboarding) are open to every member of the panel: no permission.
    |
    */

    'pages' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            Dashboard::class,
            'App\\Filament\\Admin\\Pages\\Dashboard',
            'App\\Filament\\Teacher\\Pages\\Dashboard',
            'App\\Filament\\Student\\Pages\\Dashboard',
            'App\\Filament\\Partner\\Pages\\Dashboard',
            'App\\Filament\\Partner\\Pages\\OrganizationProfile',
            'App\\Filament\\Shared\\Pages\\Security',
            'App\\Filament\\Shared\\Pages\\Privacy',
            'App\\Filament\\Shared\\Pages\\Onboarding',
            'App\\Filament\\Shared\\Pages\\Auth\\EditProfile',
            // Community member pages (Phase 4): rule-based access (CommunityAccess::canParticipate), no permission.
            'App\\Filament\\Student\\Pages\\Community\\Feed',
            'App\\Filament\\Student\\Pages\\Community\\Spaces',
            'App\\Filament\\Student\\Pages\\Community\\ViewSpace',
            'App\\Filament\\Student\\Pages\\Community\\ViewPost',
            'App\\Filament\\Teacher\\Pages\\Community\\Feed',
            'App\\Filament\\Teacher\\Pages\\Community\\Spaces',
            'App\\Filament\\Teacher\\Pages\\Community\\ViewSpace',
            'App\\Filament\\Teacher\\Pages\\Community\\ViewPost',
            // Campus pages (Phases 5-6): rule-based access (canAccess per panel + module rules), no permission.
            'App\\Filament\\Shared\\Pages\\Messaging\\Messages',
            'App\\Filament\\Shared\\Pages\\Notifications\\NotificationCenter',
            'App\\Filament\\Shared\\Pages\\Notifications\\NotificationSettings',
            'App\\Filament\\Shared\\Pages\\Announcements\\Announcements',
            'App\\Filament\\Shared\\Pages\\Events\\Events',
            'App\\Filament\\Shared\\Pages\\Events\\ViewEvent',
            'App\\Filament\\Shared\\Pages\\Events\\EventCheckIn',
            'App\\Filament\\Shared\\Pages\\Volunteering\\Volunteering',
            'App\\Filament\\Shared\\Pages\\Volunteering\\ViewInitiative',
            'App\\Filament\\Shared\\Pages\\Calendar\\Calendar',
            // Projects and incubator member pages (Phase 7): rule-based access (canAccess per panel + rules).
            'App\\Filament\\Shared\\Pages\\Projects\\MyProjects',
            'App\\Filament\\Shared\\Pages\\Projects\\ProjectWorkspace',
            'App\\Filament\\Shared\\Pages\\Projects\\ProjectVoting',
            'App\\Filament\\Shared\\Pages\\Projects\\ProjectReviews',
            'App\\Filament\\Shared\\Pages\\Projects\\ReviewProject',
            'App\\Filament\\Shared\\Pages\\Incubator\\MyJourney',
            'App\\Filament\\Shared\\Pages\\Incubator\\Mentees',
            'App\\Filament\\Shared\\Pages\\Incubator\\MenteeJourney',
            'App\\Filament\\Shared\\Pages\\Incubator\\PitchJury',
            // Phase 8 member pages: rule-based access (canAccess per panel + rules).
            'App\\Filament\\Shared\\Pages\\Talents\\MyTalentProfile',
            'App\\Filament\\Shared\\Pages\\Talents\\TalentDirectory',
            'App\\Filament\\Shared\\Pages\\Talents\\TalentProfileView',
            'App\\Filament\\Shared\\Pages\\Certificates\\MyCertificates',
            'App\\Filament\\Shared\\Pages\\Recognition\\MyAchievements',
            'App\\Filament\\Shared\\Pages\\Recognition\\LeaderboardPage',
            'App\\Filament\\Partner\\Pages\\MyAgreements',
            // Phase 9: the search page (rule-based: the member's available search types).
            'App\\Filament\\Shared\\Pages\\Search\\GlobalSearchPage',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Widgets
    |--------------------------------------------------------------------------
    |
    | The Phase 1 dashboard widgets decide their visibility through policies
    | (UserPolicy::viewAny, Approve:User), not View:<Widget> permissions, so
    | they are excluded: otherwise the role editor would offer permissions
    | that config/asr-permissions.php does not define. A widget that needs its
    | own permission is added to the config (and removed from this list).
    |
    */

    'widgets' => [
        'subject' => 'class',
        'prefix' => 'view',
        'exclude' => [
            AccountWidget::class,
            FilamentInfoWidget::class,
            'App\\Filament\\Admin\\Widgets\\MembersOverview',
            'App\\Filament\\Admin\\Widgets\\PendingApprovals',
            'App\\Filament\\Admin\\Widgets\\RegistrationsChart',
            'App\\Filament\\Admin\\Widgets\\MembersByFacultyChart',
            'App\\Filament\\Admin\\Widgets\\WelcomeCard',
            'App\\Filament\\Admin\\Widgets\\InstitutionsOverview',
            'App\\Filament\\Admin\\Widgets\\PendingPartnerApplications',
            'App\\Filament\\Partner\\Widgets\\PartnerWelcome',
            'App\\Filament\\Partner\\Widgets\\OrganizationCompleteness',
            'App\\Filament\\Student\\Widgets\\AlumniCard',
            // Visible with View:ManageCompanyProfileSettings (Phase 3).
            'App\\Filament\\Admin\\Widgets\\ContentToFillWidget',
            // Member hub widgets (Phases 5-6): rule-based, each checks its feature flag.
            'App\\Filament\\Shared\\Widgets\\ActiveAnnouncements',
            'App\\Filament\\Shared\\Widgets\\UpcomingEvents',
            'App\\Filament\\Shared\\Widgets\\VolunteerHoursStat',
            'App\\Filament\\Shared\\Widgets\\RecognitionSummary',
            // Phase 9 insights widgets: visible with the custom View:Insights permission.
            'App\\Filament\\Admin\\Widgets\\InsightsOverview',
            'App\\Filament\\Admin\\Widgets\\InsightsTrendsChart',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Permissions
    |--------------------------------------------------------------------------
    |
    | Mirrors the custom permissions of config/asr-permissions.php.
    | Labels are translated through `asr.permission_labels` (see Localization).
    |
    */

    'custom_permissions' => [
        'Approve:User' => 'Approve users',
        'Impersonate:User' => 'Impersonate users',
        'Graduate:User' => 'Graduate students (alumni)',
        'Access:AdminPanel' => 'Access the admin panel',
        'Access:AllInstitutions' => 'Every institution (national scope)',
        'Approve:PartnerApplication' => 'Approve or reject partner applications',
        'Approve:Testimonial' => 'Approve or reject testimonials',
        'ViewConsent:Testimonial' => 'See and download testimonial consent documents',
        'Export:NewsletterSubscriber' => 'Export the newsletter mailing list',
        'Resolve:ContentReport' => 'Resolve community reports',
        'Moderate:Post' => 'Moderate community posts and comments',
        'ViewAny:TalentProfile' => 'Browse the talent directory',
        'Update:TalentProfile' => 'Hide or show talent profiles',
        'Send:NewsletterIssue' => 'Send newsletter issues',
        'Award:Badge' => 'Award and revoke badges manually',
        'Revoke:Certificate' => 'Revoke certificates',
        'View:Insights' => 'View the admin dashboard insights',
    ],

    /*
    |--------------------------------------------------------------------------
    | Entity Discovery
    |--------------------------------------------------------------------------
    |
    | ASR has four panels (admin, teacher, student, partner): discover entities in all of them.
    |
    */

    'discovery' => [
        'discover_all_resources' => true,
        'discover_all_widgets' => true,
        'discover_all_pages' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Policy
    |--------------------------------------------------------------------------
    |
    | Shield registers App\Policies\RolePolicy for its role model when the
    | file exists (AppServiceProvider registers it explicitly as well).
    |
    */

    'register_role_policy' => true,

];

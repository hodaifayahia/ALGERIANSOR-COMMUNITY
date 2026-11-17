<?php

namespace App\Console\Commands;

use App\Enums\Role;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

#[Signature('asr:permissions-matrix
    {--path=docs/permissions.md : Output file, relative to the project root}
    {--check : Fail when the file is missing or out of date instead of writing it}')]
#[Description('Render docs/permissions.md (permissions × roles) from config/asr-permissions.php')]
class PermissionsMatrixCommand extends Command
{
    /**
     * Section titles of the permission groups of config/asr-permissions.php.
     *
     * @var array<string, string>
     */
    private const array GROUP_TITLES = [
        'users' => 'Users',
        'institutions' => 'Institutions',
        'faculties' => 'Faculties',
        'departments' => 'Departments',
        'causes' => 'Causes',
        'organizations' => 'Partner organisations',
        'partner_applications' => 'Partner applications',
        'roles' => 'Roles (Shield)',
        'activity' => 'Activity log',
        'website' => 'Public website content',
        'engagement' => 'Contact messages and newsletter',
        'community' => 'Community (spaces, posts, reports)',
        'communication' => 'Communication (announcements, messaging settings)',
        'activities' => 'Activities (events, volunteering initiatives)',
        'projects' => 'Projects (SRFP projects, MFI incubator, pitch days, project settings)',
        'talents' => 'Talents (directory, hiding profiles)',
        'partnerships' => 'Partnerships (agreements registry)',
        'news' => 'News and newsletter issues',
        'recognition' => 'Recognition (badges, points ledger, certificates)',
        'settings' => 'Settings pages',
        'reports' => 'Reports',
        'panels' => 'Panels',
    ];

    /**
     * Plain-English meaning of each action prefix ({subject} = plural subject, {one} = singular).
     *
     * @var array<string, string>
     */
    private const array ACTIONS = [
        'ViewAny' => 'List {subject}',
        'View' => 'View {one} details',
        'Create' => 'Create {subject}',
        'Update' => 'Edit {subject}',
        'Delete' => 'Delete {subject}',
        'Restore' => 'Restore deleted {subject}',
        'ForceDelete' => 'Permanently delete {subject}',
        'DeleteAny' => 'Bulk delete {subject}',
        'RestoreAny' => 'Bulk restore {subject}',
        'ForceDeleteAny' => 'Bulk permanently delete {subject}',
        'Approve' => 'Approve pending {subject}',
        'Impersonate' => 'Impersonate {subject} (support)',
        'Graduate' => 'Graduate {subject} (alumni status)',
        'Access' => 'Enter {subject}',
        'ViewConsent' => 'See and download the private consent documents of {subject}',
        'Export' => 'Export {subject}',
        'Moderate' => 'Moderate (hide, unhide, remove, restore) {subject} and their comments',
        'Resolve' => 'Resolve (dismiss or act on) {subject}',
        'Send' => 'Send {subject} (test and real send)',
        'Award' => 'Award and revoke {subject} manually',
        'Revoke' => 'Revoke {subject}',
    ];

    /**
     * Subjects whose plain-English names are not derived from the class name: [plural, singular].
     *
     * @var array<string, array{string, string}>
     */
    private const array SUBJECTS = [
        'AdminPanel' => ['the admin panel', 'the admin panel'],
        'AllInstitutions' => ['every institution (national scope)', 'every institution (national scope)'],
        'Activity' => ['activity log entries', 'activity log entry'],
        'Organization' => ['partner organisations', 'partner organisation'],
        'FaqItem' => ['FAQ questions', 'FAQ question'],
        'NewsletterSubscriber' => ['newsletter subscribers (the mailing list)', 'newsletter subscriber'],
        'ConversionFunnel' => ['the conversion funnel report', 'the conversion funnel report'],
        'Insights' => ['the admin dashboard insights (KPIs and trends)', 'the admin dashboard insights (KPIs and trends)'],
        'Reports' => ['the Reports page (exports of the institution)', 'the Reports page (exports of the institution)'],
        'Space' => ['community spaces and clubs', 'community space or club'],
        'Post' => ['community posts', 'community post'],
        'ContentReport' => ['community content reports', 'community content report'],
        'Announcement' => ['announcements', 'announcement'],
        'Event' => ['events', 'event'],
        'Initiative' => ['volunteering initiatives', 'volunteering initiative'],
        'Project' => ['SRFP projects', 'SRFP project'],
        'MfiJourney' => ['MFI incubator journeys', 'MFI incubator journey'],
        'PitchDay' => ['pitch days', 'pitch day'],
        'TalentProfile' => ['talent profiles', 'talent profile'],
        'Agreement' => ['partnership agreements', 'partnership agreement'],
        'NewsPost' => ['news articles', 'news article'],
        'NewsletterIssue' => ['newsletter issues', 'newsletter issue'],
        'Badge' => ['badges', 'badge'],
        'PointEntry' => ['points ledger entries', 'points ledger entry'],
        'Certificate' => ['certificates', 'certificate'],
    ];

    /**
     * Rules enforced by policies on top of the permission checks (they bind administrators too).
     *
     * @var list<string>
     */
    private const array BUSINESS_RULES = [
        '**Institutions** — institution administrators act only on records of their own institution; national administrators (the `admin` role holding `Access:AllInstitutions`) act on every institution and, while switched to one institution, see only it but may still move records and write platform-level data (`ChecksInstitution`, `InstitutionScope`).',
        '**Institutions** — only the `admin` role is national: `Access:AllInstitutions` has no effect on any other role, even when ticked in the role editor (`User::canAccessAllInstitutions()`).',
        '**Institutions** — institution administrators view and edit their own institution only; e-mail domains, the domain restriction, the code, `is_active` and `sort_order` are edited by national administrators only, and an e-mail domain belongs to at most one institution.',
        '**Institutions** — only national administrators create or delete institutions; the primary institution and institutions that still have faculties, members or local causes cannot be deleted (`InstitutionPolicy::delete`, `Institution::hasDependents()`).',
        '**Users** — every record action needs `User::canManageAccountOf()`: national administrators have no institution and are invisible to, and unmanageable by, institution administrators; institution administrators cannot edit, delete, restore or impersonate other administrators of their institution (only themselves where the action allows it); partners and other members without an institution are managed by national administrators only.',
        '**Users** — only national administrators assign the roles `admin` and `institution_admin` and the auxiliary role `media_cell`; the role `partner` is only given by the partner approval.',
        '**Users** — nobody can delete or permanently delete their own account (`delete`, `forceDelete`).',
        '**Users** — nobody can impersonate themselves; administrators (platform and institution) can never be impersonated; only active accounts can be impersonated (`impersonate`, `User::canBeImpersonated()`).',
        '**Users** — only pending accounts that are not deleted can be approved (`approve`).',
        '**Users** — only students (member type `student`, not deleted) can be graduated, and only alumni can be reverted (`graduate`, `revertGraduation`).',
        '**Faculties** — a faculty that still has departments or members cannot be deleted (`delete`, `Faculty::hasDependents()`) nor change institution (`Faculty::booted()`).',
        '**Departments** — a department that still has members cannot be deleted (`delete`, `Department::hasMembers()`) nor change faculty, and no department changes institution (`Department::booted()`).',
        '**Causes** — shared causes (the SDGs and every cause without an institution) are edited and deleted by national administrators only (`CausePolicy`); local causes belong to one institution.',
        '**Partner organisations** — a partner views and edits its own organisation only (`OrganizationPolicy`); creating, deleting and restoring organisations is administrative.',
        '**Partner applications** — applications come from the public form only (`create` is never allowed); only pending applications can be edited, approved, rejected or withdrawn, and a rejection needs a reason (`PartnerApplicationPolicy`).',
        '**Roles** — the system roles `admin`, `institution_admin`, `teacher`, `student`, `partner` and `media_cell` cannot be deleted or renamed (`RolePolicy::delete`, `AppServiceProvider::protectSystemRoles()`), and roles are never deleted in bulk (`RolePolicy::deleteAny`); the `admin` role cannot be edited, it always holds every permission (`RolePolicy::update`).',
        '**Activity log** — read-only: nobody can create, edit or delete entries (`ActivityPolicy`); institution administrators see only the entries of their institution, and entries without an institution (platform-level) are national-only.',
        '**Bulk actions** on institution-scoped resources authorise each record (`authorizeIndividualRecords()`), except exports, which are scoped by query.',
        '**Public website** — public pages, sections, site images, FAQ, testimonials, team, media mentions, APK releases, contact messages and newsletter subscribers are platform-level (no institution): access is purely by permission, institution administrators and partners hold none of the `website`, `engagement` and `reports` permissions (except the Phase 9 `View:Insights` and `View:Reports` of institution administrators, whose numbers and exports cover their institution only) nor the company profile and public site settings pages, and their activity entries are national-only (`PlatformLevel`).',
        '**Public website** — the media cell edits the public content but holds no APK release permission, cannot permanently delete testimonials, cannot see testimonial consent documents (`ViewConsent:Testimonial`) and holds no contact message or newsletter subscriber permission (Law 18-07, minimal access).',
        '**Public pages** — pages are seeded per page key and never created or deleted; the hero section is never moved, hidden or deleted, and a type that is not repeatable appears at most once per page (`PublicPagePolicy`, `PageSectionPolicy`).',
        '**Testimonials** — only pending or rejected testimonials with recorded consent that are not deleted can be approved (`TestimonialPolicy::approve`).',
        '**APK releases** — only drafts can be deleted; publishing needs an uploaded APK (`AppReleasePolicy`).',
        '**Messaging** — no permission: active administrators, teachers and students use it while the `messaging` module is on; partners have no messaging. The rules apply to starting a conversation or adding someone to a group (replying only needs active participation and no block): national administrators reach anyone, institution administrators anyone of their institution, teachers the teachers, students and administrators of their institution, students their institution\'s administrators, teachers they share a space, event or initiative with (or whose inbox is open) and, when the messaging settings allow it, students they share such a context with; a block in either direction stops it (`MessagingAccess`, `ConversationPolicy`, `MessagePolicy`).',
        '**Announcements, events and initiatives** — teachers hold no permission: they write announcements only to the spaces they own or moderate, and manage only the events they organise and the initiatives they supervise; students and teachers register for events and volunteer through rule-based abilities (`AnnouncementPolicy`, `EventPolicy`, `InitiativePolicy`, `VolunteerHourPolicy`). National announcements (no institution) are written by national administrators only; institution administrators act on their institution only, and the messaging settings page is national-only.',
        '**Projects and incubator** — students and teachers hold no permission: while the `projects` (SRFP) or `incubator` (MFI) module is on, student participants draft projects as team leads and edit them with their members while a draft or after changes are requested, teachers score the projects they are assigned to review, participants vote on showcased projects of their institution during an open window (never on their own team\'s project), students run their own incubator journey, the mentor they choose reviews their stages, and jurors score the entries of the pitch days they sit on (`ProjectPolicy`, `ProjectReviewPolicy`, `MfiJourneyPolicy`, `PitchDayPolicy`). Committee abilities (assigning reviewers, decisions, voting windows, stage reviews without a mentor, pitch days) need the `projects` permissions on the institution; the project settings page is national-only.',
        '**Talents** — students hold no permission: while the `talents` module is on, student participants own one talent profile and choose who sees it (only them, their institution, their institution and partners, or the public `/talents` page with consent); participants and partners read the directory within those levels, hidden profiles are visible only to their owner and to holders of `Update:TalentProfile` on the institution (`TalentProfilePolicy`, `TalentProfile::visibleTo()`).',
        '**Agreements** — the registry is platform-level; institution administrators only view agreements linked to their institution, partners read their own organisation\'s agreements and signed copies while the `agreements` module is on (never the responsible persons), and one agreement is the ASR agreement shown on the public site (`AgreementPolicy`).',
        '**News and newsletter** — news articles are platform-level and edited by administrators and the media cell (no permanent deletion for the media cell); newsletter issues are administrators-only (Law 18-07), edited and deleted while drafts and sent once to the confirmed subscribers of their locale (`NewsPostPolicy`, `NewsletterIssuePolicy`).',
        '**Recognition** — members hold no permission: they read their own points, badges and certificates; the points ledger is append-only (manual adjustments with a reason, no edits or deletions), badges are awarded and revoked manually for members of the administrator\'s institution while the `gamification` module is on, and certificates are issued and revoked on the institution, never edited (`PointEntryPolicy`, `BadgePolicy`, `CertificatePolicy`).',
        '**Contact messages and newsletter** — both come from the public forms only (`create` is never allowed) and subscribers are never edited; exporting the mailing list needs `Export:NewsletterSubscriber` (`ContactMessagePolicy`, `NewsletterSubscriberPolicy`).',
        '**Community** — members take part without any permission: active teachers and students (staff and alumni included) of an institution, while the `community` module is on, act according to their space membership and space role (owner, moderator, member) (`CommunityAccess`, `SpacePolicy`, `PostPolicy`, `CommentPolicy`); partners and administrators have no member pages. Only teachers create spaces from their panel, only teachers post reflections, and polls are for teachers or the space\'s owner and moderators; clubs are created in `/admin` only.',
        '**Community** — spaces, posts, comments and reports belong to one institution: content of another institution, invite-only spaces for non-members, spaces a member is banned from, hidden content for anyone but its author and the space\'s moderators, and posts of deleted spaces or deleted authors answer 404. The community permissions act on the administrator\'s institution only (national administrators: every institution); the community settings page (banned words, automatic hide threshold) is national-only.',
    ];

    /**
     * @var list<string>
     */
    private const array PANEL_RULES = [
        'Every panel requires an **active** account (status `active`, not deleted) with a **verified e-mail** (`User::canAccessPanel()`).',
        '`/admin` — `admin` role (national), `institution_admin` role with an institution (restricted to it), or `media_cell` role holding `Access:AdminPanel`.',
        '`/teacher` — `teacher` role.',
        '`/student` — `student` role (students, alumni who have `member_type = alumni`, and staff members who have `member_type = staff`).',
        '`/partner` — `partner` role whose organisation is active and not deleted; otherwise the partner panel answers 403.',
        'Sign-in redirects with `User::homeUrl()`: unverified → e-mail verification notice, pending → `/account/pending`, otherwise the home panel (`User::homePanelId()`). Suspended and rejected accounts cannot sign in.',
        'Teachers and students finish the onboarding wizard before using their panel (`User::needsOnboarding()`).',
        'Administrators (`admin` and `institution_admin`) must confirm two-factor authentication when `asr.security.admin_two_factor_required` is on.',
        'Profile, security, privacy and onboarding pages need no permission: every member of the panel uses them for their own account.',
    ];

    public function handle(Filesystem $files): int
    {
        $path = base_path((string) $this->option('path'));
        $markdown = $this->render();

        if ($this->option('check')) {
            if (! $files->exists($path) || $files->get($path) !== $markdown) {
                $this->components->error("The permissions matrix [{$this->option('path')}] is out of date. Run: php artisan asr:permissions-matrix");

                return self::FAILURE;
            }

            $this->components->info('The permissions matrix is up to date.');

            return self::SUCCESS;
        }

        $files->ensureDirectoryExists(dirname($path));
        $files->put($path, $markdown);

        $this->components->info("Permissions matrix written to [{$this->option('path')}].");

        return self::SUCCESS;
    }

    public function render(): string
    {
        /** @var array<string, list<string>> $groups */
        $groups = config('asr-permissions.groups', []);

        /** @var array<string, list<string>> $roles */
        $roles = config('asr-permissions.roles', []);

        $roleNames = array_keys($roles);

        $lines = [
            '# Permissions matrix',
            '',
            '> Generated by `php artisan asr:permissions-matrix` from `config/asr-permissions.php`. Do not edit by hand:',
            '> change the config, run the command and `php artisan db:seed --class=RolesAndPermissionsSeeder`.',
            '',
            'Permission names use Filament Shield\'s `{Action}:{Subject}` format. Policies (`app/Policies`) check them with',
            '`checkPermissionTo()` and add the business rules listed below. There is no `Gate::before` bypass: the `admin`',
            'role holds every permission explicitly, so business rules apply to administrators too.',
            '',
            '## Roles',
            '',
            '| Role | Arabic label | Kind | Lands on |',
            '|---|---|---|---|',
        ];

        foreach ($roleNames as $roleName) {
            $role = Role::tryFrom($roleName);
            $arabic = $role !== null ? (string) __('enums.role.'.$role->value, [], 'ar') : '—';
            $kind = $role === null ? 'custom' : ($role->isPrimary() ? 'primary' : 'auxiliary');
            $panel = $role?->panelId();

            $lines[] = sprintf(
                '| `%s` | %s | %s | %s |',
                $roleName,
                $arabic,
                $kind,
                $panel !== null ? '`/'.$panel.'`' : ($role === Role::MediaCell ? '`/admin` (with `Access:AdminPanel`)' : '—'),
            );
        }

        $lines[] = '';
        $lines[] = 'A user has exactly one primary role; `media_cell` is optional and held on top of it.';
        $lines[] = 'Staff members (`member_type = staff`) and alumni (`member_type = alumni`) have the `student` role.';
        $lines[] = 'National administrators (`admin`) and partners (`partner`) belong to no institution; every other member belongs to one.';
        $lines[] = '';
        $lines[] = '## Permissions';
        $lines[] = '';
        $lines[] = 'Legend: ✅ granted · — not granted.';

        foreach ($groups as $group => $permissions) {
            $lines[] = '';
            $lines[] = '### '.(self::GROUP_TITLES[$group] ?? Str::headline($group));
            $lines[] = '';
            $lines[] = '| Permission | Meaning | '.implode(' | ', array_map(fn (string $role): string => '`'.$role.'`', $roleNames)).' |';
            $lines[] = '|---|---|'.str_repeat('---|', count($roleNames));

            foreach ($permissions as $permission) {
                $cells = array_map(
                    fn (string $role): string => in_array($permission, $roles[$role], true) ? '✅' : '—',
                    $roleNames,
                );

                $lines[] = sprintf('| `%s` | %s | %s |', $permission, $this->meaning($permission), implode(' | ', $cells));
            }
        }

        $lines[] = '';
        $lines[] = '## Panel access';
        $lines[] = '';

        foreach (self::PANEL_RULES as $rule) {
            $lines[] = '- '.$rule;
        }

        $lines[] = '';
        $lines[] = '## Business rules enforced in policies';
        $lines[] = '';

        foreach (self::BUSINESS_RULES as $rule) {
            $lines[] = '- '.$rule;
        }

        $lines[] = '';
        $lines[] = sprintf(
            '_%d permissions, %d roles._',
            count((array) config('asr-permissions.permissions', [])),
            count($roleNames),
        );
        $lines[] = '';

        return implode("\n", $lines);
    }

    protected function meaning(string $permission): string
    {
        [$action, $subject] = array_pad(explode(':', $permission, 2), 2, '');

        if (str_starts_with($subject, 'Manage') && str_ends_with($subject, 'Settings')) {
            return 'Open the '.Str::of($subject)->after('Manage')->before('Settings')->headline()->lower().' settings page';
        }

        $singular = Str::of($subject)->headline()->lower()->toString();
        [$plural, $singular] = self::SUBJECTS[$subject] ?? [Str::plural($singular), $singular];

        return str_replace(
            ['{subject}', '{one}'],
            [$plural, $singular],
            self::ACTIONS[$action] ?? Str::headline($action).' {subject}',
        );
    }
}

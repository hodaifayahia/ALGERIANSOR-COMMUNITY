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
        'faculties' => 'Faculties',
        'departments' => 'Departments',
        'causes' => 'Causes',
        'roles' => 'Roles (Shield)',
        'activity' => 'Activity log',
        'settings' => 'Settings pages',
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
        'Access' => 'Enter {subject}',
    ];

    /**
     * Subjects whose plain-English names are not derived from the class name: [plural, singular].
     *
     * @var array<string, array{string, string}>
     */
    private const array SUBJECTS = [
        'AdminPanel' => ['the admin panel', 'the admin panel'],
        'Activity' => ['activity log entries', 'activity log entry'],
    ];

    /**
     * Rules enforced by policies on top of the permission checks (they bind administrators too).
     *
     * @var list<string>
     */
    private const array BUSINESS_RULES = [
        '**Users** — nobody can delete or permanently delete their own account (`delete`, `forceDelete`).',
        '**Users** — nobody can impersonate themselves; administrators can never be impersonated; only active accounts can be impersonated (`impersonate`, `User::canBeImpersonated()`).',
        '**Users** — only pending accounts that are not deleted can be approved (`approve`).',
        '**Faculties** — a faculty that still has departments or members cannot be deleted (`delete`, `Faculty::hasDependents()`).',
        '**Departments** — a department that still has members cannot be deleted (`delete`, `Department::hasMembers()`).',
        '**Roles** — the system roles `admin`, `teacher`, `student` and `media_cell` cannot be deleted or renamed (`RolePolicy::delete`, `AppServiceProvider::protectSystemRoles()`), and roles are never deleted in bulk (`RolePolicy::deleteAny`); the `admin` role cannot be edited, it always holds every permission (`RolePolicy::update`).',
        '**Activity log** — read-only: nobody can create, edit or delete entries (`ActivityPolicy`).',
        '**Bulk actions** (`deleteAny`, `restoreAny`, `forceDeleteAny`) only check the permission: bulk actions must skip records the per-record rules protect.',
    ];

    /**
     * @var list<string>
     */
    private const array PANEL_RULES = [
        'Every panel requires an **active** account (status `active`, not deleted) with a **verified e-mail** (`User::canAccessPanel()`).',
        '`/admin` — `admin` role, or `media_cell` role holding `Access:AdminPanel`.',
        '`/teacher` — `teacher` role.',
        '`/student` — `student` role (students, and staff members who have `member_type = staff`).',
        'Sign-in redirects with `User::homeUrl()`: unverified → e-mail verification notice, pending → `/account/pending`, otherwise the home panel (`User::homePanelId()`). Suspended and rejected accounts cannot sign in.',
        'Teachers and students finish the onboarding wizard before using their panel (`User::needsOnboarding()`).',
        'Administrators must confirm two-factor authentication when `asr.security.admin_two_factor_required` is on.',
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
        $lines[] = 'Staff members (`member_type = staff`) get the `student` role.';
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

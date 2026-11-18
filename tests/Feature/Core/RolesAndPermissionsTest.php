<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\AppRelease;
use App\Models\Cause;
use App\Models\ContactMessage;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\FaqItem;
use App\Models\Institution;
use App\Models\MediaMention;
use App\Models\NewsletterSubscriber;
use App\Models\Organization;
use App\Models\PageSection;
use App\Models\PartnerApplication;
use App\Models\PublicPage;
use App\Models\SiteImage;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use App\Models\UserProfile;
use App\Policies\ActivityPolicy;
use App\Policies\AppReleasePolicy;
use App\Policies\CausePolicy;
use App\Policies\ContactMessagePolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\FacultyPolicy;
use App\Policies\FaqItemPolicy;
use App\Policies\InstitutionPolicy;
use App\Policies\MediaMentionPolicy;
use App\Policies\NewsletterSubscriberPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\PageSectionPolicy;
use App\Policies\PartnerApplicationPolicy;
use App\Policies\PublicPagePolicy;
use App\Policies\RolePolicy;
use App\Policies\SiteImagePolicy;
use App\Policies\TeamMemberPolicy;
use App\Policies\TestimonialPolicy;
use App\Policies\UserPolicy;
use App\Policies\UserProfilePolicy;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Gate;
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
        ->and(RoleModel::findByName(Role::MediaCell->value)->permissions->pluck('name')->all())->toEqualCanonicalizing(config('asr-permissions.roles.media_cell'))
        ->and(RoleModel::findByName(Role::Teacher->value)->permissions)->toBeEmpty()
        ->and(RoleModel::findByName(Role::Student->value)->permissions)->toBeEmpty();
});

test('every seeded role holds exactly the permissions the config lists for it', function (Role $role): void {
    /** @var list<string> $configured */
    $configured = config("asr-permissions.roles.{$role->value}");
    $roleModel = RoleModel::findByName($role->value);
    $member = tap(User::factory()->create())->assignRole($role->value);

    expect($configured)->toBeArray();

    foreach (config('asr-permissions.permissions') as $permission) {
        $expected = in_array($permission, $configured, true);

        expect($roleModel->hasPermissionTo($permission))->toBe($expected, "role [{$role->value}] permission [{$permission}]")
            ->and($member->checkPermissionTo($permission))->toBe($expected, "member with only [{$role->value}] permission [{$permission}]");
    }

    expect($roleModel->permissions->pluck('name')->all())->toEqualCanonicalizing($configured);
})->with(fn (): array => Role::cases());

test('the seeder is idempotent, repairs drifted roles and deletes permissions absent from the config', function (): void {
    RoleModel::findByName(Role::Teacher->value)->givePermissionTo('ViewAny:User');
    RoleModel::findByName(Role::Admin->value)->revokePermissionTo('Delete:User');
    Permission::findOrCreate('View:CustomWidget', 'web');
    RoleModel::findByName(Role::Admin->value)->givePermissionTo('View:CustomWidget');
    createUser(Role::Student)->givePermissionTo('View:CustomWidget');

    $this->seed(RolesAndPermissionsSeeder::class);
    $this->seed(RolesAndPermissionsSeeder::class);

    expect(RoleModel::query()->count())->toBe(count(Role::cases()))
        ->and(Permission::query()->where('name', 'ViewAny:User')->count())->toBe(1)
        ->and(RoleModel::findByName(Role::Teacher->value)->permissions)->toBeEmpty()
        ->and(RoleModel::findByName(Role::Admin->value)->hasPermissionTo('Delete:User'))->toBeTrue()
        ->and(Permission::query()->where('name', 'View:CustomWidget')->exists())->toBeFalse()
        ->and(Permission::query()->count())->toBe(count(config('asr-permissions.permissions')));
});

test('the seeder prunes the retired homepage settings permission from an existing database', function (): void {
    Permission::findOrCreate('View:ManageHomepageSettings', 'web');
    RoleModel::findByName(Role::MediaCell->value)->givePermissionTo('View:ManageHomepageSettings');
    RoleModel::findByName(Role::Admin->value)->givePermissionTo('View:ManageHomepageSettings');

    $this->seed(RolesAndPermissionsSeeder::class);

    expect(Permission::query()->where('name', 'View:ManageHomepageSettings')->exists())->toBeFalse()
        ->and(createUser(Role::Admin)->checkPermissionTo('View:ManageHomepageSettings'))->toBeFalse()
        ->and(RoleModel::findByName(Role::MediaCell->value)->permissions->pluck('name')->all())->toEqualCanonicalizing(config('asr-permissions.roles.media_cell'));
});

test('permission checks see the seeded roles immediately', function (): void {
    $admin = createUser(Role::Admin);

    expect($admin->checkPermissionTo('Approve:User'))->toBeTrue()
        ->and($admin->checkPermissionTo('Unknown:Permission'))->toBeFalse()
        ->and(createUser(Role::Teacher)->checkPermissionTo('ViewAny:User'))->toBeFalse();
});

test('policies are registered for every model', function (string $model, string $policy): void {
    expect(Gate::getPolicyFor($model))->toBeInstanceOf($policy);
})->with([
    'user' => [User::class, UserPolicy::class],
    'user profile' => [UserProfile::class, UserProfilePolicy::class],
    'faculty' => [Faculty::class, FacultyPolicy::class],
    'department' => [Department::class, DepartmentPolicy::class],
    'cause' => [Cause::class, CausePolicy::class],
    'Shield role' => [RoleModel::class, RolePolicy::class],
    'activity' => [Activity::class, ActivityPolicy::class],
    'institution' => [Institution::class, InstitutionPolicy::class],
    'organization' => [Organization::class, OrganizationPolicy::class],
    'partner application' => [PartnerApplication::class, PartnerApplicationPolicy::class],
    'public page' => [PublicPage::class, PublicPagePolicy::class],
    'page section' => [PageSection::class, PageSectionPolicy::class],
    'site image' => [SiteImage::class, SiteImagePolicy::class],
    'FAQ item' => [FaqItem::class, FaqItemPolicy::class],
    'testimonial' => [Testimonial::class, TestimonialPolicy::class],
    'team member' => [TeamMember::class, TeamMemberPolicy::class],
    'media mention' => [MediaMention::class, MediaMentionPolicy::class],
    'app release' => [AppRelease::class, AppReleasePolicy::class],
    'contact message' => [ContactMessage::class, ContactMessagePolicy::class],
    'newsletter subscriber' => [NewsletterSubscriber::class, NewsletterSubscriberPolicy::class],
]);

test('the config covers the Phase 2 permissions', function (): void {
    $groups = config('asr-permissions.groups');

    expect(array_keys($groups))->toBe(['users', 'institutions', 'faculties', 'departments', 'causes', 'organizations', 'partner_applications', 'roles', 'activity', 'website', 'engagement', 'community', 'communication', 'activities', 'projects', 'talents', 'partnerships', 'news', 'recognition', 'settings', 'reports', 'panels'])
        ->and($groups['users'])->toContain('Graduate:User')
        ->and($groups['institutions'])->toBe(['ViewAny:Institution', 'View:Institution', 'Create:Institution', 'Update:Institution', 'Delete:Institution', 'Access:AllInstitutions'])
        ->and($groups['organizations'])->toBe(['ViewAny:Organization', 'View:Organization', 'Create:Organization', 'Update:Organization', 'Delete:Organization', 'Restore:Organization', 'ForceDelete:Organization', 'DeleteAny:Organization'])
        ->and($groups['partner_applications'])->toBe(['ViewAny:PartnerApplication', 'View:PartnerApplication', 'Update:PartnerApplication', 'Delete:PartnerApplication', 'Restore:PartnerApplication', 'ForceDelete:PartnerApplication', 'Approve:PartnerApplication']);
});

test('the seeder applies the Phase 2 role map', function (): void {
    $permissionsOf = fn (Role $role): array => RoleModel::findByName($role->value)->permissions->pluck('name')->sort()->values()->all();
    $institutionAdmin = $permissionsOf(Role::InstitutionAdmin);

    expect(RoleModel::findByName(Role::Admin->value)->hasPermissionTo('Access:AllInstitutions'))->toBeTrue()
        ->and($permissionsOf(Role::Partner))->toBe(['Update:Organization', 'View:Organization'])
        ->and($institutionAdmin)->toEqualCanonicalizing(config('asr-permissions.roles.institution_admin'))
        ->and($institutionAdmin)->toContain('Graduate:User', 'Impersonate:User', 'Approve:User', 'Update:Institution', 'DeleteAny:Cause', 'View:Activity')
        ->and($institutionAdmin)->not->toContain('ForceDelete:User', 'ForceDeleteAny:User', 'Access:AllInstitutions', 'Create:Institution', 'Delete:Institution')
        ->and(array_filter($institutionAdmin, fn (string $permission): bool => str_ends_with($permission, 'Settings') || str_ends_with($permission, ':Role') || str_ends_with($permission, ':PartnerApplication')))->toBe([])
        ->and($permissionsOf(Role::Teacher))->toBe([])
        ->and($permissionsOf(Role::Student))->toBe([]);
});

test('Shield lists the Phase 2 custom permissions, resources and excluded pages and widgets', function (): void {
    expect(config('filament-shield.custom_permissions'))->toHaveKeys(['Graduate:User', 'Approve:PartnerApplication', 'Access:AllInstitutions'])
        ->and(config('filament-shield.resources.manage'))->toHaveKeys([
            'App\\Filament\\Admin\\Resources\\Institutions\\InstitutionResource',
            'App\\Filament\\Admin\\Resources\\Organizations\\OrganizationResource',
            'App\\Filament\\Admin\\Resources\\PartnerApplications\\PartnerApplicationResource',
        ])
        ->and(config('filament-shield.pages.exclude'))->toContain('App\\Filament\\Partner\\Pages\\Dashboard', 'App\\Filament\\Partner\\Pages\\OrganizationProfile')
        ->and(config('filament-shield.widgets.exclude'))->toContain(
            'App\\Filament\\Admin\\Widgets\\InstitutionsOverview',
            'App\\Filament\\Admin\\Widgets\\PendingPartnerApplications',
            'App\\Filament\\Partner\\Widgets\\PartnerWelcome',
            'App\\Filament\\Partner\\Widgets\\OrganizationCompleteness',
            'App\\Filament\\Student\\Widgets\\AlumniCard',
        );
});

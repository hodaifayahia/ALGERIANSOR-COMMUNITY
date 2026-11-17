<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Filament\Admin\Resources\Activities\ActivityResource;
use App\Filament\Admin\Resources\Causes\CauseResource;
use App\Filament\Admin\Resources\Departments\DepartmentResource;
use App\Filament\Admin\Resources\Faculties\FacultyResource;
use App\Filament\Admin\Resources\Roles\Pages\ListRoles;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Navigation\NavigationGroup;
use App\Models\User;
use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource as ShieldRoleResource;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * Filament Shield's role editor, published as App\Filament\Admin\Resources\Roles\RoleResource: filed under
 * Members with translated labels, showing role names in the member's language, and listing the ASR
 * resources, settings pages and custom permissions.
 */

it('replaces the role resource of Filament Shield in the admin panel', function (): void {
    expect(Filament::getPanel('admin')?->getResources())
        ->toContain(RoleResource::class)
        ->not->toContain(ShieldRoleResource::class);
});

it('files the role editor under the members group with translated labels', function (string $locale): void {
    app()->setLocale($locale);

    expect(RoleResource::getNavigationGroup())->toBe(NavigationGroup::Members)
        ->and(RoleResource::getNavigationLabel())->toBe(__('admin.roles.navigation_label'))
        ->and(RoleResource::getModelLabel())->toBe(__('models.role.singular'))
        ->and(RoleResource::getPluralModelLabel())->toBe(__('models.role.plural'));
})->with(['ar', 'fr', 'en']);

it('lists the ASR resources with the permissions of their policies', function (): void {
    $resources = FilamentShield::getResources();

    expect($resources)->toHaveKeys([
        UserResource::class,
        FacultyResource::class,
        DepartmentResource::class,
        CauseResource::class,
        ActivityResource::class,
        RoleResource::class,
    ])
        ->and(array_column($resources[ActivityResource::class]['permissions'], 'key'))->toBe(['ViewAny:Activity', 'View:Activity'])
        ->and(array_column($resources[FacultyResource::class]['permissions'], 'key'))->toContain('Delete:Faculty', 'DeleteAny:Faculty')
        ->and(array_column($resources[UserResource::class]['permissions'], 'key'))->toContain('ViewAny:User', 'ForceDeleteAny:User');
});

it('offers only permissions that exist for the admin resources', function (): void {
    $offered = collect(FilamentShield::getResources())
        ->only([UserResource::class, FacultyResource::class, DepartmentResource::class, CauseResource::class, ActivityResource::class, RoleResource::class])
        ->flatMap(fn (array $resource): array => array_column($resource['permissions'], 'key'))
        ->merge(array_keys(FilamentShield::getCustomPermissions()))
        ->unique()
        ->values();

    expect($offered->diff(config('asr-permissions.permissions'))->values()->all())->toBe([]);
});

it('lists the settings pages and the custom permissions', function (): void {
    $pagePermissions = collect(FilamentShield::getPages())
        ->flatMap(fn (array $page): array => array_keys($page['permissions']))
        ->all();

    expect($pagePermissions)->toContain(
        'View:ManageGeneralSettings',
        'View:ManageBrandingSettings',
        'View:ManageRegistrationSettings',
        'View:ManageFeatureSettings',
        'View:ManageCompanyProfileSettings',
        'View:ManagePublicSiteSettings',
        'View:ConversionFunnel',
    )
        ->and($pagePermissions)->not->toContain('View:ManageHomepageSettings')
        ->and(array_keys(FilamentShield::getCustomPermissions()))->toBe([
            'Approve:User',
            'Impersonate:User',
            'Graduate:User',
            'Access:AdminPanel',
            'Access:AllInstitutions',
            'Approve:PartnerApplication',
            'Approve:Testimonial',
            'ViewConsent:Testimonial',
            'Export:NewsletterSubscriber',
            'Resolve:ContentReport',
            'Moderate:Post',
            'ViewAny:TalentProfile',
            'Update:TalentProfile',
            'Send:NewsletterIssue',
            'Award:Badge',
            'Revoke:Certificate',
            'View:Insights',
        ]);
});

it('shows the resources and custom permissions in the role editor', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create(['locale' => Locale::Ar]);

    $this->actingAs($admin)
        ->get(RoleResource::getUrl('create'))
        ->assertOk()
        ->assertSee(__('models.user.singular'))
        ->assertSee(__('models.faculty.singular'))
        ->assertSee(__('models.activity.singular'))
        ->assertSee(__('asr.permission_labels.approve_user'))
        ->assertSee(__('asr.permission_labels.impersonate_user'));
});

it('lists the system roles in the language of the administrator', function (Locale $locale, string $mediaCell, string $administrator): void {
    $admin = User::factory()->admin()->withTwoFactor()->create(['locale' => $locale]);

    $this->actingAs($admin)
        ->get(RoleResource::getUrl('index'))
        ->assertOk()
        ->assertSee($mediaCell)
        ->assertSee($administrator)
        ->assertDontSee('Media Cell');
})->with([
    'Arabic' => [Locale::Ar, 'خلية الإعلام والاتصال', 'مدير المنصة'],
    'French' => [Locale::Fr, 'Cellule médias et communication', 'Administrateur'],
    'English' => [Locale::En, 'Media & Communication Cell', 'Administrator'],
]);

it('keeps the headline of a custom role name', function (): void {
    RoleModel::create(['name' => 'content_editors', 'guard_name' => 'web']);
    $admin = User::factory()->admin()->withTwoFactor()->create(['locale' => Locale::Ar]);

    $this->actingAs($admin)
        ->get(RoleResource::getUrl('index'))
        ->assertOk()
        ->assertSee('Content Editors');
});

it('finds a system role by its translated label or by its stored name', function (): void {
    app()->setLocale('ar');
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $mediaCell = RoleModel::findByName(Role::MediaCell->value);
    $teacher = RoleModel::findByName(Role::Teacher->value);

    Livewire::test(ListRoles::class)
        ->searchTable('خلية')
        ->assertCanSeeTableRecords([$mediaCell])
        ->assertCanNotSeeTableRecords([$teacher])
        ->searchTable('teacher')
        ->assertCanSeeTableRecords([$teacher])
        ->assertCanNotSeeTableRecords([$mediaCell]);
});

it('titles the edit page with the translated role name', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create(['locale' => Locale::Ar]);

    $this->actingAs($admin)
        ->get(RoleResource::getUrl('edit', ['record' => RoleModel::findByName(Role::MediaCell->value)]))
        ->assertOk()
        ->assertSee('تعديل خلية الإعلام والاتصال')
        ->assertDontSee('تعديل media_cell');
});

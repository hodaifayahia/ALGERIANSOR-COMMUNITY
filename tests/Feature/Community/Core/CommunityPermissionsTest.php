<?php

use App\Enums\Role;
use App\Filament\Admin\Pages\Settings\ManageCommunitySettings;
use App\Filament\Admin\Resources\ContentReports\ContentReportResource;
use App\Filament\Admin\Resources\Spaces\SpaceResource;
use App\Models\User;
use App\Support\Community\CommunityException;
use App\Support\Community\CommunityRateLimits;
use Spatie\Permission\Models\Role as RoleModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Permissions of the community (Phase 4 contract §5.3) and the per-member rate limits (§6).
 */

it('defines the community permission group', function (): void {
    expect(config('asr-permissions.groups.community'))->toBe([
        'ViewAny:Space', 'View:Space', 'Create:Space', 'Update:Space', 'Delete:Space', 'Restore:Space', 'ForceDelete:Space',
        'DeleteAny:Space', 'ViewAny:ContentReport', 'View:ContentReport', 'Resolve:ContentReport', 'Moderate:Post',
        'View:ManageCommunitySettings',
    ]);
});

it('grants the community permissions to administrators only', function (): void {
    $community = config('asr-permissions.groups.community');
    $institutionAdmin = RoleModel::findByName(Role::InstitutionAdmin->value)->permissions->pluck('name');
    $admin = RoleModel::findByName(Role::Admin->value)->permissions->pluck('name');

    expect($admin)->toContain(...$community)
        ->and($institutionAdmin)->toContain(...array_diff($community, ['View:ManageCommunitySettings']))
        ->and($institutionAdmin)->not->toContain('View:ManageCommunitySettings');

    foreach ([Role::Teacher, Role::Student, Role::Partner, Role::MediaCell] as $role) {
        expect(RoleModel::findByName($role->value)->permissions->pluck('name')->intersect($community))->toBeEmpty();
    }
});

it('registers the community resources, settings page and member pages with Shield', function (): void {
    expect(config('filament-shield.resources.manage'))
        ->toHaveKey(SpaceResource::class, ['viewAny', 'view', 'create', 'update', 'delete', 'restore', 'forceDelete', 'deleteAny'])
        ->toHaveKey(ContentReportResource::class, ['viewAny', 'view'])
        ->and(config('filament-shield.custom_permissions'))->toHaveKeys(['Resolve:ContentReport', 'Moderate:Post'])
        ->and(config('filament-shield.pages.exclude'))->toContain(
            'App\\Filament\\Student\\Pages\\Community\\Feed',
            'App\\Filament\\Teacher\\Pages\\Community\\ViewPost',
        )
        ->and(ManageCommunitySettings::permissionName())->toBe('View:ManageCommunitySettings');

    foreach (['ar', 'fr', 'en'] as $locale) {
        foreach (['resolve_content_report', 'moderate_post', 'view_manage_community_settings'] as $key) {
            expect(__("asr.permission_labels.{$key}", [], $locale))->not->toBe("asr.permission_labels.{$key}");
        }
    }
});

it('keeps docs/permissions.md in sync', function (): void {
    $this->artisan('asr:permissions-matrix', ['--check' => true])->assertSuccessful();
});

it('opens the community settings page to national administrators only', function (): void {
    actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());
    get(ManageCommunitySettings::getUrl(panel: 'admin'))->assertForbidden();

    actingAs(User::factory()->admin()->withTwoFactor()->create());
    get(ManageCommunitySettings::getUrl(panel: 'admin'))->assertOk();
});

it('throttles community writes per member and bucket', function (): void {
    config(['asr.community.limits.reports_per_hour' => 2]);
    $student = createUser(Role::Student);
    $other = createUser(Role::Student);
    $limits = app(CommunityRateLimits::class);

    $limits->hit('reports', $student);
    $limits->hit('reports', $student);

    expect(fn () => $limits->hit('reports', $student))->toThrow(CommunityException::class)
        ->and(fn () => $limits->hit('reports', $other))->not->toThrow(CommunityException::class)
        ->and(fn () => $limits->hit('posts', $student))->not->toThrow(CommunityException::class)
        ->and(fn () => $limits->hit('unknown', $student))->toThrow(InvalidArgumentException::class);
});

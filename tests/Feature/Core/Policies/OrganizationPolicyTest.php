<?php

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;

/*
 * OrganizationPolicy (contract §5.2): partners view and edit their own organisation only, whatever their closed
 * institution view; administrators review organisations; creating, deleting and restoring is administrative.
 */

it('lets a closed-mode partner view and edit its own organisation and nothing else', function (): void {
    $own = Organization::factory()->create();
    $other = Organization::factory()->create();
    $partner = User::factory()->partner($own)->create();

    $this->actingAs($partner);

    expect(CurrentInstitution::instance()->mode())->toBe(InstitutionMode::Closed)
        ->and($own->hasMember($partner))->toBeTrue()
        ->and($partner->can('view', $own))->toBeTrue()
        ->and($partner->can('update', $own))->toBeTrue()
        ->and($partner->can('view', $other))->toBeFalse()
        ->and($partner->can('update', $other))->toBeFalse()
        ->and($partner->can('viewAny', Organization::class))->toBeFalse()
        ->and($partner->can('create', Organization::class))->toBeFalse()
        ->and($partner->can('delete', $own))->toBeFalse()
        ->and($partner->primaryOrganization()?->is($own))->toBeTrue();
});

it('gives national administrators every organisation action except bulk restores', function (): void {
    $admin = createUser(Role::Admin);
    $organization = Organization::factory()->create();

    expect($admin->can('viewAny', Organization::class))->toBeTrue()
        ->and($admin->can('view', $organization))->toBeTrue()
        ->and($admin->can('create', Organization::class))->toBeTrue()
        ->and($admin->can('update', $organization))->toBeTrue()
        ->and($admin->can('delete', $organization))->toBeTrue()
        ->and($admin->can('restore', $organization))->toBeTrue()
        ->and($admin->can('forceDelete', $organization))->toBeTrue()
        ->and($admin->can('deleteAny', Organization::class))->toBeTrue()
        ->and($admin->can('restoreAny', Organization::class))->toBeFalse()
        ->and($admin->can('forceDeleteAny', Organization::class))->toBeFalse();
});

it('lets institution administrators view organisations without editing them', function (): void {
    $administrator = createUser(Role::InstitutionAdmin);
    $organization = Organization::factory()->create();

    expect($administrator->can('viewAny', Organization::class))->toBeTrue()
        ->and($administrator->can('view', $organization))->toBeTrue()
        ->and($administrator->can('update', $organization))->toBeFalse()
        ->and($administrator->can('delete', $organization))->toBeFalse();
});

it('refuses organisations to teachers and students', function (Role $role): void {
    $member = createUser($role);
    $organization = Organization::factory()->create();

    expect($member->can('viewAny', Organization::class))->toBeFalse()
        ->and($member->can('view', $organization))->toBeFalse()
        ->and($member->can('update', $organization))->toBeFalse();
})->with([Role::Teacher, Role::Student]);

it('picks the first active, non-deleted organisation as the partner\'s own', function (): void {
    $inactive = Organization::factory()->inactive()->create();
    $deleted = Organization::factory()->create();
    $active = Organization::factory()->create();
    $partner = User::factory()->partner($inactive)->create();
    $deleted->members()->attach($partner->id, ['role' => 'owner']);
    $active->members()->attach($partner->id, ['role' => 'owner']);
    $deleted->delete();

    $partner->unsetRelation('organizations');

    expect($partner->primaryOrganization()?->is($active))->toBeTrue()
        ->and($partner->hasActiveOrganization())->toBeTrue();
});

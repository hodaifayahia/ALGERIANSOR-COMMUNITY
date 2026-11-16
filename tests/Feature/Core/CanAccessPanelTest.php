<?php

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;
use Database\Factories\UserFactory;
use Filament\Facades\Filament;
use Filament\Panel;
use Spatie\Permission\Models\Role as RoleModel;

dataset('members', [
    'admin' => [fn (): UserFactory => User::factory()->admin(), ['admin']],
    'institution admin' => [fn (): UserFactory => User::factory()->institutionAdmin(), ['admin']],
    'teacher' => [fn (): UserFactory => User::factory()->teacher(), ['teacher']],
    'student' => [fn (): UserFactory => User::factory()->student(), ['student']],
    'alumni' => [fn (): UserFactory => User::factory()->alumni(), ['student']],
    'staff' => [fn (): UserFactory => User::factory()->staff(), ['student']],
    'partner' => [fn (): UserFactory => User::factory()->partner(), ['partner']],
    'student in the media cell' => [fn (): UserFactory => User::factory()->student()->mediaCell(), ['admin', 'student']],
    'media cell only' => [fn (): UserFactory => User::factory()->afterCreating(fn (User $user) => $user->assignRole(Role::MediaCell->value)), ['admin']],
    'no role' => [fn (): UserFactory => User::factory(), []],
]);

dataset('account states', [
    'active and verified' => [fn (UserFactory $factory): UserFactory => $factory, true],
    'pending' => [fn (UserFactory $factory): UserFactory => $factory->pending(), false],
    'suspended' => [fn (UserFactory $factory): UserFactory => $factory->suspended(), false],
    'rejected' => [fn (UserFactory $factory): UserFactory => $factory->rejected(), false],
    'unverified' => [fn (UserFactory $factory): UserFactory => $factory->unverified(), false],
    'deleted' => [fn (UserFactory $factory): UserFactory => $factory->afterCreating(fn (User $user) => $user->delete()), false],
]);

dataset('panels', ['admin', 'teacher', 'student', 'partner']);

it('opens a panel only to active verified members of the matching role', function (Closure $member, array $rolePanels, Closure $state, bool $usableAccount, string $panelId): void {
    $panel = Filament::getPanel($panelId);
    expect($panel)->not->toBeNull();

    /** @var User $user */
    $user = $state($member())->create();

    expect($user->canAccessPanel($panel))->toBe($usableAccount && in_array($panelId, $rolePanels, true));
})->with('members')->with('account states')->with('panels');

it('closes the admin panel to the media cell when the role loses Access:AdminPanel', function (): void {
    RoleModel::findByName(Role::MediaCell->value)->revokePermissionTo('Access:AdminPanel');

    $member = User::factory()->student()->mediaCell()->create();

    expect($member->canAccessPanel(Filament::getPanel('admin')))->toBeFalse()
        ->and($member->canAccessPanel(Filament::getPanel('student')))->toBeTrue();
});

it('keeps the admin panel open to administrators whatever their permissions', function (): void {
    RoleModel::findByName(Role::Admin->value)->syncPermissions([]);

    expect(User::factory()->admin()->create()->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});

it('refuses unknown panels', function (): void {
    $panel = Panel::make()->id('partners');

    expect(User::factory()->admin()->create()->canAccessPanel($panel))->toBeFalse();
});

it('closes the admin panel to an institution administrator without an institution', function (): void {
    $administrator = User::factory()->institutionAdmin()->national()->create();

    expect($administrator->institution_id)->toBeNull()
        ->and($administrator->canAccessPanel(Filament::getPanel('admin')))->toBeFalse();
});

it('closes the partner panel when the organisation is inactive or deleted', function (Closure $breakOrganization): void {
    $organization = Organization::factory()->create();
    $partner = User::factory()->partner($organization)->create();

    expect($partner->canAccessPanel(Filament::getPanel('partner')))->toBeTrue();

    $breakOrganization($organization);

    expect($partner->fresh()?->canAccessPanel(Filament::getPanel('partner')))->toBeFalse();
})->with([
    'inactive' => [fn (Organization $organization) => $organization->update(['is_active' => false])],
    'deleted' => [fn (Organization $organization) => $organization->delete()],
]);

it('closes the partner panel to a partner without an organisation', function (): void {
    $partner = User::factory()->national()->afterCreating(fn (User $user) => $user->assignRole(Role::Partner->value))->create();

    expect($partner->canAccessPanel(Filament::getPanel('partner')))->toBeFalse();
});

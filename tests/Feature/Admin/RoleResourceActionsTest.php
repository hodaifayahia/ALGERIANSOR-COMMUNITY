<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\Roles\Pages\CreateRole;
use App\Filament\Admin\Resources\Roles\Pages\EditRole;
use App\Filament\Admin\Resources\Roles\Pages\ListRoles;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Models\Activity;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * The role editor's own actions (App\Filament\Admin\Resources\Roles\RoleResource, Shield's pages): creating a role
 * from the create form with its permissions, and deleting a custom role from the list or the edit page. The system
 * roles of App\Enums\Role are never deletable (RolePolicy::delete()).
 */

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

it('creates a role with its permissions from the create form', function (): void {
    Livewire::test(CreateRole::class)
        ->fillForm([
            'name' => 'content_editors',
            'custom_permissions_tab' => ['Access:AdminPanel', 'Moderate:Post'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $role = RoleModel::query()->where('name', 'content_editors')->sole();

    expect($role->guard_name)->toBe('web')
        ->and($role->permissions->pluck('name')->sort()->values()->all())->toBe(['Access:AdminPanel', 'Moderate:Post'])
        ->and(Activity::query()->forSubject($role)->where('event', 'created')->value('causer_id'))->toBe($this->admin->id);
});

it('requires a role name that is not taken', function (): void {
    $roleCount = RoleModel::query()->count();

    Livewire::test(CreateRole::class)
        ->fillForm(['name' => Role::Teacher->value])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);

    Livewire::test(CreateRole::class)
        ->fillForm(['name' => ''])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required']);

    expect(RoleModel::query()->count())->toBe($roleCount);
});

it('deletes a custom role from the list and takes it away from its members', function (): void {
    $customRole = RoleModel::findOrCreate('content_editors', 'web');
    $member = createUser(Role::Teacher);
    $member->assignRole($customRole);

    Livewire::test(ListRoles::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($customRole));

    $this->assertModelMissing($customRole);

    expect($member->refresh()->getRoleNames()->all())->toBe([Role::Teacher->value])
        ->and(Activity::query()->forSubject($customRole)->where('event', 'deleted')->value('causer_id'))->toBe($this->admin->id);
});

it('deletes a custom role from its edit page', function (): void {
    $customRole = RoleModel::findOrCreate('content_editors', 'web');

    Livewire::test(EditRole::class, ['record' => $customRole->getRouteKey()])
        ->assertActionVisible(DeleteAction::class)
        ->callAction(DeleteAction::class)
        ->assertRedirect(RoleResource::getUrl('index'));

    $this->assertModelMissing($customRole);
});

it('never offers to delete a system role from its edit page', function (Role $role): void {
    $systemRole = RoleModel::findByName($role->value);

    if ($role === Role::Admin) {
        // The admin role cannot even be edited (RolePolicy::update()).
        $this->get(RoleResource::getUrl('edit', ['record' => $systemRole]))->assertForbidden();
    } else {
        Livewire::test(EditRole::class, ['record' => $systemRole->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);
    }

    $this->assertModelExists($systemRole);
})->with(Role::cases());

it('does not let an administrator without the permission delete a custom role', function (): void {
    $customRole = RoleModel::findOrCreate('content_editors', 'web');
    RoleModel::findByName(Role::Admin->value)->revokePermissionTo('Delete:Role');
    $this->admin->refresh();

    Livewire::test(ListRoles::class)
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($customRole));

    $this->assertModelExists($customRole);
});

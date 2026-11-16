<?php

use App\Enums\Role;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

dataset('role policy actors', [
    'admin' => [fn (): User => createUser(Role::Admin), true],
    'teacher' => [fn (): User => createUser(Role::Teacher), false],
    'student' => [fn (): User => createUser(Role::Student), false],
    'staff' => [fn (): User => createStaff(), false],
    'media cell' => [fn (): User => createUser(Role::MediaCell), false],
]);

dataset('role policy abilities', [
    'viewAny' => ['viewAny', fn (): string => RoleModel::class],
    'create' => ['create', fn (): string => RoleModel::class],
    'view' => ['view', fn (): RoleModel => RoleModel::findOrCreate('editor', 'web')],
    'update' => ['update', fn (): RoleModel => RoleModel::findOrCreate('editor', 'web')],
    'delete' => ['delete', fn (): RoleModel => RoleModel::findOrCreate('editor', 'web')],
]);

it('grants role abilities to administrators only', function (Closure $actor, bool $granted, string $ability, Closure $target): void {
    expect($actor()->can($ability, $target()))->toBe($granted);
})->with('role policy actors')->with('role policy abilities');

it('forbids deleting the system roles', function (Role $role): void {
    expect(createUser(Role::Admin)->can('delete', RoleModel::findByName($role->value)))->toBeFalse();
})->with(Role::cases());

it('forbids deleting roles in bulk, administrators included', function (Closure $actor): void {
    expect($actor()->can('deleteAny', RoleModel::class))->toBeFalse();
})->with([
    'admin' => [fn (): User => createUser(Role::Admin)],
    'media cell' => [fn (): User => createUser(Role::MediaCell)],
]);

/*
 * Filament authorizes a bulk delete with the policy's deleteAny() only, and allows it when the method
 * is missing: the role editor must never offer it, while custom roles keep their own delete action.
 */
it('never offers the bulk deletion of roles in the role editor', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Filament::setCurrentPanel('admin');

    $customRole = RoleModel::findOrCreate('editor', 'web');
    $roleResource = Filament::getPanel('admin')->getModelResource(RoleModel::class);

    expect($roleResource)->not->toBeNull()
        ->and($roleResource::canDeleteAny())->toBeFalse();

    Livewire::test($roleResource::getPages()['index']->getPage())
        ->assertActionHidden(TestAction::make(DeleteBulkAction::class)->table()->bulk())
        ->assertActionVisible(TestAction::make(DeleteAction::class)->table($customRole))
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table(RoleModel::findByName(Role::Teacher->value)));
});

it('forbids editing the admin role but allows editing the other system roles', function (): void {
    $admin = createUser(Role::Admin);

    expect($admin->can('update', RoleModel::findByName(Role::Admin->value)))->toBeFalse()
        ->and($admin->can('update', RoleModel::findByName(Role::Teacher->value)))->toBeTrue()
        ->and($admin->can('update', RoleModel::findByName(Role::MediaCell->value)))->toBeTrue();
});

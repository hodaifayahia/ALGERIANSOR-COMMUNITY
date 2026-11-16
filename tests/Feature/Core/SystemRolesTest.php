<?php

use App\Enums\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * The system roles are matched by name everywhere (hasRole(), panel access, registration, the seeder):
 * AppServiceProvider::protectSystemRoles() refuses to rename them or change their guard, from code and
 * from Shield's role editor, while their permissions stay editable.
 */

it('refuses to rename a system role or to change its guard', function (Role $role, array $changes): void {
    expect(fn () => RoleModel::findByName($role->value)->update($changes))
        ->toThrow(ValidationException::class, __('asr.roles.system_role_locked'));

    expect(RoleModel::query()->where('name', $role->value)->where('guard_name', 'web')->exists())->toBeTrue();
})->with(Role::cases())->with([
    'name' => [['name' => 'renamed']],
    'guard' => [['guard_name' => 'api']],
]);

it('still renames custom roles and saves system roles that keep their name', function (): void {
    RoleModel::findOrCreate('editor', 'web')->update(['name' => 'reviewer']);
    RoleModel::findByName(Role::Teacher->value)->update(['name' => Role::Teacher->value, 'guard_name' => 'web']);

    expect(RoleModel::query()->where('name', 'reviewer')->exists())->toBeTrue()
        ->and(RoleModel::query()->where('name', Role::Teacher->value)->exists())->toBeTrue();
});

it('shows the refusal under the name field of the role editor and keeps the role', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Filament::setCurrentPanel('admin');

    $editPage = Filament::getPanel('admin')->getModelResource(RoleModel::class)::getPages()['edit']->getPage();
    $teacher = RoleModel::findByName(Role::Teacher->value);

    Livewire::test($editPage, ['record' => $teacher->getRouteKey()])
        ->fillForm(['name' => 'أستاذ'])
        ->call('save')
        ->assertHasFormErrors(['name'])
        ->assertSee(__('asr.roles.system_role_locked'));

    expect($teacher->fresh()?->name)->toBe(Role::Teacher->value);

    Livewire::test($editPage, ['record' => $teacher->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('lets the role editor rename a custom role', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Filament::setCurrentPanel('admin');

    $editPage = Filament::getPanel('admin')->getModelResource(RoleModel::class)::getPages()['edit']->getPage();
    $customRole = RoleModel::findOrCreate('editor', 'web');

    Livewire::test($editPage, ['record' => $customRole->getRouteKey()])
        ->fillForm(['name' => 'reviewer'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($customRole->fresh()?->name)->toBe('reviewer');
});

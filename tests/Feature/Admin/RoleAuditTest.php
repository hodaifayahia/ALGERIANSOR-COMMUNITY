<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\User;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\EditRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * Role changes reach the audit trail (App\Providers\AdministrationServiceProvider): roles created, renamed and
 * deleted, and the permissions granted to or revoked from them in the role editor (Filament Shield).
 */

/**
 * Event and changes of each audit entry about the role, oldest first.
 *
 * @return list<array{0: string|null, 1: array<string, mixed>|null}>
 */
function roleAuditEntries(RoleModel $role): array
{
    return Activity::query()
        ->forSubject($role)
        ->orderBy('id')
        ->get()
        ->map(fn (Activity $entry): array => [$entry->event, $entry->attribute_changes?->toArray()])
        ->all();
}

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
});

it('audits the roles an administrator creates, renames and deletes', function (): void {
    $this->actingAs($this->admin);

    $role = RoleModel::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->update(['name' => 'editors']);
    $role->delete();

    expect(roleAuditEntries($role))->toEqual([
        ['created', ['attributes' => ['name' => 'editor']]],
        ['updated', ['attributes' => ['name' => 'editors'], 'old' => ['name' => 'editor']]],
        ['deleted', ['old' => ['name' => 'editors']]],
    ])
        ->and(Activity::query()->forSubject($role)->pluck('causer_id')->unique()->all())->toBe([$this->admin->id]);
});

it('audits the permissions granted to and revoked from a role', function (): void {
    $this->actingAs($this->admin);
    $role = RoleModel::findByName(Role::Teacher->value);

    $role->givePermissionTo('ViewAny:User', 'View:User');
    $role->syncPermissions(['View:User', 'Update:User']);
    $role->revokePermissionTo('Update:User');

    expect(roleAuditEntries($role))->toBe([
        ['permissions_granted', ['attributes' => ['permissions' => ['View:User', 'ViewAny:User']]]],
        ['permissions_revoked', ['old' => ['permissions' => ['View:User', 'ViewAny:User']]]],
        ['permissions_granted', ['attributes' => ['permissions' => ['Update:User', 'View:User']]]],
        ['permissions_revoked', ['old' => ['permissions' => ['Update:User']]]],
    ]);
});

it('audits a permission change saved in the role editor', function (): void {
    $this->actingAs($this->admin);
    // A custom role holding only custom permissions: the media cell now also holds Phase 3 resource permissions,
    // which the editor's resource tabs list only once their resources exist.
    $role = RoleModel::create(['name' => 'editor', 'guard_name' => 'web']);
    $role->givePermissionTo('Access:AdminPanel');
    Activity::query()->forSubject($role)->delete();

    Livewire::test(EditRole::class, ['record' => $role->getRouteKey()])
        ->fillForm(['custom_permissions_tab' => ['Access:AdminPanel', 'Impersonate:User']])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($role->refresh()->permissions->pluck('name')->sort()->values()->all())->toBe(['Access:AdminPanel', 'Impersonate:User'])
        ->and(roleAuditEntries($role))->toBe([
            ['permissions_revoked', ['old' => ['permissions' => ['Access:AdminPanel']]]],
            ['permissions_granted', ['attributes' => ['permissions' => ['Access:AdminPanel', 'Impersonate:User']]]],
        ])
        ->and(Activity::query()->forSubject($role)->pluck('causer_id')->unique()->all())->toBe([$this->admin->id]);
});

it('leaves seeding and changes made without a signed-in member out of the audit trail', function (): void {
    RoleModel::findByName(Role::Teacher->value)->givePermissionTo('ViewAny:User');
    RoleModel::create(['name' => 'editor', 'guard_name' => 'web']);

    $this->seed(RolesAndPermissionsSeeder::class);

    expect(RoleModel::findByName(Role::Teacher->value)->permissions)->toBeEmpty()
        ->and(Activity::query()->where('subject_type', (new RoleModel)->getMorphClass())->exists())->toBeFalse();
});

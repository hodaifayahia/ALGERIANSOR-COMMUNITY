<?php

use App\Enums\Role;
use App\Models\Faculty;
use App\Models\Institution;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * InstitutionPolicy (contract §5.2): institution administrators view and edit their own institution only; national
 * administrators create and delete institutions; the primary institution and institutions with dependents stay.
 */

beforeEach(function (): void {
    $this->primary = primaryInstitution();
    $this->other = createInstitution();
});

it('gives national administrators every institution action', function (): void {
    $admin = createUser(Role::Admin);

    expect($admin->can('viewAny', Institution::class))->toBeTrue()
        ->and($admin->can('create', Institution::class))->toBeTrue()
        ->and($admin->can('view', $this->other))->toBeTrue()
        ->and($admin->can('update', $this->other))->toBeTrue()
        ->and($admin->can('delete', $this->other))->toBeTrue()
        ->and($admin->can('deleteAny', Institution::class))->toBeFalse();
});

it('never deletes the primary institution or an institution with faculties or members', function (): void {
    $admin = createUser(Role::Admin);
    $withFaculty = createInstitution();
    Faculty::factory()->forInstitution($withFaculty)->create();

    expect($admin->can('delete', $this->primary))->toBeFalse()
        ->and($admin->can('delete', $withFaculty))->toBeFalse();
});

it('lets an institution administrator view and edit their own institution only', function (): void {
    $administrator = createUser(Role::InstitutionAdmin);

    expect($administrator->can('viewAny', Institution::class))->toBeTrue()
        ->and($administrator->can('view', $this->primary))->toBeTrue()
        ->and($administrator->can('update', $this->primary))->toBeTrue()
        ->and($administrator->can('view', $this->other))->toBeFalse()
        ->and($administrator->can('update', $this->other))->toBeFalse()
        ->and($administrator->can('create', Institution::class))->toBeFalse()
        ->and($administrator->can('delete', $this->other))->toBeFalse();
});

it('does not make an institution administrator national when the role editor grants national permissions', function (): void {
    RoleModel::findByName(Role::InstitutionAdmin->value)->givePermissionTo(['Access:AllInstitutions', 'Create:Institution', 'Delete:Institution']);
    $administrator = createUser(Role::InstitutionAdmin);

    expect($administrator->checkPermissionTo('Access:AllInstitutions'))->toBeTrue()
        ->and($administrator->canAccessAllInstitutions())->toBeFalse()
        ->and($administrator->can('create', Institution::class))->toBeFalse()
        ->and($administrator->can('view', $this->other))->toBeFalse()
        ->and($administrator->can('delete', $this->other))->toBeFalse();
});

it('refuses institutions to members without the permissions', function (Role $role): void {
    $member = createUser($role);

    expect($member->can('viewAny', Institution::class))->toBeFalse()
        ->and($member->can('view', $this->primary))->toBeFalse()
        ->and($member->can('update', $this->primary))->toBeFalse();
})->with([Role::Teacher, Role::Student, Role::Partner, Role::MediaCell]);

it('makes national a national administrator only while the admin role holds Access:AllInstitutions', function (): void {
    $admin = createUser(Role::Admin);
    expect($admin->canAccessAllInstitutions())->toBeTrue();

    RoleModel::findByName(Role::Admin->value)->revokePermissionTo('Access:AllInstitutions');

    expect(createUser(Role::Admin)->canAccessAllInstitutions())->toBeFalse();
});

<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\User;

dataset('user policy actors', [
    'admin' => [fn (): User => createUser(Role::Admin), true],
    'teacher' => [fn (): User => createUser(Role::Teacher), false],
    'student' => [fn (): User => createUser(Role::Student), false],
    'staff' => [fn (): User => createStaff(), false],
    'media cell' => [fn (): User => createUser(Role::MediaCell), false],
]);

dataset('user policy abilities', [
    'viewAny' => ['viewAny', fn (): string => User::class],
    'create' => ['create', fn (): string => User::class],
    'deleteAny' => ['deleteAny', fn (): string => User::class],
    'restoreAny' => ['restoreAny', fn (): string => User::class],
    'forceDeleteAny' => ['forceDeleteAny', fn (): string => User::class],
    'view' => ['view', fn (): User => createUser(Role::Student)],
    'update' => ['update', fn (): User => createUser(Role::Student)],
    'delete' => ['delete', fn (): User => createUser(Role::Student)],
    'restore' => ['restore', fn (): User => tap(createUser(Role::Student))->delete()],
    'forceDelete' => ['forceDelete', fn (): User => createUser(Role::Student)],
    'approve' => ['approve', fn (): User => User::factory()->pending()->teacher()->create()],
    'impersonate' => ['impersonate', fn (): User => createUser(Role::Student)],
]);

it('grants user abilities to administrators only', function (Closure $actor, bool $granted, string $ability, Closure $target): void {
    expect($actor()->can($ability, $target()))->toBe($granted);
})->with('user policy actors')->with('user policy abilities');

it('forbids administrators to delete or permanently delete themselves', function (): void {
    $admin = createUser(Role::Admin);

    expect($admin->can('delete', $admin))->toBeFalse()
        ->and($admin->can('forceDelete', $admin))->toBeFalse()
        ->and($admin->can('delete', createUser(Role::Admin)))->toBeTrue();
});

it('forbids impersonating yourself, administrators and inactive accounts', function (Closure $target): void {
    $admin = createUser(Role::Admin);

    expect($admin->can('impersonate', $target($admin)))->toBeFalse();
})->with([
    'yourself' => [fn (User $admin): User => $admin],
    'another administrator' => [fn (): User => createUser(Role::Admin)],
    'a suspended member' => [fn (): User => createUser(Role::Student, ['status' => AccountStatus::Suspended])],
    'a pending teacher' => [fn (): User => User::factory()->pending()->teacher()->create()],
    'a deleted member' => [fn (): User => tap(createUser(Role::Student))->delete()],
    'an unverified member' => [fn (): User => User::factory()->student()->unverified()->create()],
]);

it('lets administrators impersonate active teachers, students and staff', function (): void {
    $admin = createUser(Role::Admin);

    expect($admin->can('impersonate', createUser(Role::Teacher)))->toBeTrue()
        ->and($admin->can('impersonate', createStaff()))->toBeTrue()
        ->and($admin->can('impersonate', createUser(Role::MediaCell)))->toBeTrue();
});

it('approves pending accounts only', function (Closure $target, bool $approvable): void {
    expect(createUser(Role::Admin)->can('approve', $target()))->toBe($approvable);
})->with([
    'pending teacher' => [fn (): User => User::factory()->pending()->teacher()->create(), true],
    'pending staff member' => [fn (): User => User::factory()->pending()->staff()->create(), true],
    'active teacher' => [fn (): User => createUser(Role::Teacher), false],
    'suspended member' => [fn (): User => createUser(Role::Student, ['status' => AccountStatus::Suspended]), false],
    'rejected teacher' => [fn (): User => User::factory()->rejected()->teacher()->create(), false],
    'deleted pending teacher' => [fn (): User => tap(User::factory()->pending()->teacher()->create())->delete(), false],
]);

it('leaves the accounts of administrators to administrators', function (string $ability): void {
    $delegate = createUser(Role::MediaCell);
    $delegate->givePermissionTo(['Update:User', 'Delete:User', 'Restore:User', 'ForceDelete:User']);
    $administrator = createUser(Role::Admin);
    $student = createUser(Role::Student);

    if ($ability === 'restore') {
        $administrator->delete();
        $student->delete();
    }

    expect($delegate->can($ability, $administrator))->toBeFalse()
        ->and($delegate->can($ability, $student))->toBeTrue()
        ->and(createUser(Role::Admin)->can($ability, $administrator))->toBeTrue();
})->with(['update', 'delete', 'restore', 'forceDelete']);

it('does not let members manage their own account through the user policy', function (): void {
    $student = createUser(Role::Student);

    expect($student->can('view', $student))->toBeFalse()
        ->and($student->can('update', $student))->toBeFalse()
        ->and($student->can('delete', $student))->toBeFalse();
});

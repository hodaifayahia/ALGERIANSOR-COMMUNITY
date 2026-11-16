<?php

use App\Enums\Role;
use App\Models\Department;
use App\Models\User;
use App\Models\UserProfile;

dataset('department policy actors', [
    'admin' => [fn (): User => createUser(Role::Admin), true],
    'teacher' => [fn (): User => createUser(Role::Teacher), false],
    'student' => [fn (): User => createUser(Role::Student), false],
    'staff' => [fn (): User => createStaff(), false],
    'media cell' => [fn (): User => createUser(Role::MediaCell), false],
]);

dataset('department policy abilities', [
    'viewAny' => ['viewAny', fn (): string => Department::class],
    'create' => ['create', fn (): string => Department::class],
    'deleteAny' => ['deleteAny', fn (): string => Department::class],
    'view' => ['view', fn (): Department => Department::factory()->create()],
    'update' => ['update', fn (): Department => Department::factory()->create()],
    'delete' => ['delete', fn (): Department => Department::factory()->create()],
]);

it('grants department abilities to administrators only', function (Closure $actor, bool $granted, string $ability, Closure $target): void {
    expect($actor()->can($ability, $target()))->toBe($granted);
})->with('department policy actors')->with('department policy abilities');

it('forbids deleting a department that still has members', function (): void {
    $department = Department::factory()->create();
    UserProfile::factory()->create(['faculty_id' => $department->faculty_id, 'department_id' => $department->id]);

    expect(createUser(Role::Admin)->can('delete', $department))->toBeFalse();
});

it('uses the preloaded member count to decide whether a department can be deleted', function (): void {
    $empty = Department::factory()->create();
    $busy = Department::factory()->create();
    UserProfile::factory()->create(['faculty_id' => $busy->faculty_id, 'department_id' => $busy->id]);
    $admin = createUser(Role::Admin);

    $departments = Department::query()->withCount('profiles')->get()->keyBy('id');

    expect($admin->can('delete', $departments[$empty->id]))->toBeTrue()
        ->and($admin->can('delete', $departments[$busy->id]))->toBeFalse();
});

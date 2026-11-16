<?php

use App\Enums\Role;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;

dataset('faculty policy actors', [
    'admin' => [fn (): User => createUser(Role::Admin), true],
    'teacher' => [fn (): User => createUser(Role::Teacher), false],
    'student' => [fn (): User => createUser(Role::Student), false],
    'staff' => [fn (): User => createStaff(), false],
    'media cell' => [fn (): User => createUser(Role::MediaCell), false],
]);

dataset('faculty policy abilities', [
    'viewAny' => ['viewAny', fn (): string => Faculty::class],
    'create' => ['create', fn (): string => Faculty::class],
    'deleteAny' => ['deleteAny', fn (): string => Faculty::class],
    'view' => ['view', fn (): Faculty => Faculty::factory()->create()],
    'update' => ['update', fn (): Faculty => Faculty::factory()->create()],
    'delete' => ['delete', fn (): Faculty => Faculty::factory()->create()],
]);

it('grants faculty abilities to administrators only', function (Closure $actor, bool $granted, string $ability, Closure $target): void {
    expect($actor()->can($ability, $target()))->toBe($granted);
})->with('faculty policy actors')->with('faculty policy abilities');

it('has no restore or force delete abilities for faculties', function (): void {
    $admin = createUser(Role::Admin);
    $faculty = Faculty::factory()->create();

    expect($admin->can('restore', $faculty))->toBeFalse()
        ->and($admin->can('forceDelete', $faculty))->toBeFalse();
});

it('forbids deleting a faculty that still has departments', function (): void {
    $faculty = Faculty::factory()->create();
    Department::factory()->for($faculty)->create();

    expect(createUser(Role::Admin)->can('delete', $faculty))->toBeFalse();
});

it('forbids deleting a faculty that still has members', function (): void {
    $faculty = Faculty::factory()->create();
    UserProfile::factory()->create(['faculty_id' => $faculty->id, 'department_id' => null]);

    expect($faculty->departments()->exists())->toBeFalse()
        ->and(createUser(Role::Admin)->can('delete', $faculty))->toBeFalse();
});

it('uses preloaded counts to decide whether a faculty can be deleted', function (): void {
    $empty = Faculty::factory()->create();
    $busy = Faculty::factory()->create();
    Department::factory()->for($busy)->create();
    $admin = createUser(Role::Admin);

    $faculties = Faculty::query()->withCount(['departments', 'profiles'])->get()->keyBy('id');

    expect($admin->can('delete', $faculties[$empty->id]))->toBeTrue()
        ->and($admin->can('delete', $faculties[$busy->id]))->toBeFalse();
});

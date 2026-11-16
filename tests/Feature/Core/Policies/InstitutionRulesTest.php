<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use Spatie\Permission\Models\Role as RoleModel;

/*
 * Institution rules of the Phase 1 policies (contract §5.2, §5.3): User::canManageAccountOf() and the
 * same-institution checks of the user, profile, faculty, department, cause and activity policies, including
 * escalation attempts through the role editor.
 */

beforeEach(function (): void {
    $this->other = createInstitution();

    $this->national = createUser(Role::Admin);
    $this->otherNational = createUser(Role::Admin);
    $this->administrator = createUser(Role::InstitutionAdmin);
    $this->colleague = createUser(Role::InstitutionAdmin);
    $this->foreignAdministrator = createUser(Role::InstitutionAdmin, ['institution_id' => $this->other->id]);
    $this->student = createUser(Role::Student);
    $this->foreignStudent = createUser(Role::Student, ['institution_id' => $this->other->id]);
    $this->partner = createUser(Role::Partner);
    $this->withoutInstitution = User::factory()->student()->national()->create();
});

it('lets national administrators manage every account', function (): void {
    foreach (['otherNational', 'national', 'administrator', 'foreignAdministrator', 'student', 'foreignStudent', 'partner', 'withoutInstitution'] as $target) {
        expect($this->national->canManageAccountOf($this->{$target}))->toBeTrue("national → {$target}");
    }
});

it('limits institution administrators to the non-administrator members of their institution and themselves', function (string $target, bool $expected): void {
    expect($this->administrator->canManageAccountOf($this->{$target}))->toBe($expected);
})->with([
    'a national administrator' => ['national', false],
    'themselves' => ['administrator', true],
    'another administrator of their institution' => ['colleague', false],
    'the administrator of another institution' => ['foreignAdministrator', false],
    'a student of their institution' => ['student', true],
    'a student of another institution' => ['foreignStudent', false],
    'a partner' => ['partner', false],
    'a member without institution' => ['withoutInstitution', false],
]);

it('keeps members of another institution out of reach of its administrator', function (): void {
    expect($this->foreignAdministrator->canManageAccountOf($this->foreignStudent))->toBeTrue()
        ->and($this->foreignAdministrator->canManageAccountOf($this->student))->toBeFalse()
        ->and($this->student->canManageAccountOf($this->foreignStudent))->toBeFalse()
        ->and($this->withoutInstitution->canManageAccountOf($this->partner))->toBeFalse();
});

it('applies the account rules to every user policy action of an institution administrator', function (): void {
    $pendingTeacher = User::factory()->teacher()->pending()->create();
    $foreignPending = User::factory()->forInstitution($this->other)->teacher()->pending()->create();
    $trashed = tap(createUser(Role::Student))->delete();

    expect($this->administrator->can('view', $this->student))->toBeTrue()
        ->and($this->administrator->can('update', $this->student))->toBeTrue()
        ->and($this->administrator->can('delete', $this->student))->toBeTrue()
        ->and($this->administrator->can('impersonate', $this->student))->toBeTrue()
        ->and($this->administrator->can('approve', $pendingTeacher))->toBeTrue()
        ->and($this->administrator->can('restore', $trashed))->toBeTrue()
        ->and($this->administrator->can('forceDelete', $trashed))->toBeFalse()
        ->and($this->administrator->can('view', $this->foreignStudent))->toBeFalse()
        ->and($this->administrator->can('update', $this->foreignStudent))->toBeFalse()
        ->and($this->administrator->can('approve', $foreignPending))->toBeFalse()
        ->and($this->administrator->can('impersonate', $this->foreignStudent))->toBeFalse()
        ->and($this->administrator->can('view', $this->national))->toBeFalse()
        ->and($this->administrator->can('update', $this->national))->toBeFalse()
        ->and($this->administrator->can('delete', $this->national))->toBeFalse()
        ->and($this->administrator->can('impersonate', $this->colleague))->toBeFalse()
        ->and($this->administrator->can('update', $this->colleague))->toBeFalse()
        ->and($this->administrator->can('update', $this->administrator))->toBeTrue()
        ->and($this->administrator->can('delete', $this->administrator))->toBeFalse();
});

it('never lets anyone impersonate an administrator, even a national one', function (): void {
    expect($this->national->can('impersonate', $this->administrator))->toBeFalse()
        ->and($this->national->can('impersonate', $this->otherNational))->toBeFalse()
        ->and($this->national->can('impersonate', $this->foreignStudent))->toBeTrue()
        ->and($this->national->can('impersonate', $this->partner))->toBeTrue();
});

it('does not let the role editor turn an institution administrator into a national one', function (): void {
    RoleModel::findByName(Role::InstitutionAdmin->value)->givePermissionTo(['Access:AllInstitutions', 'ForceDelete:User']);
    $escalated = createUser(Role::InstitutionAdmin);
    $trashed = tap(createUser(Role::Student, ['institution_id' => $this->other->id]))->delete();

    expect($escalated->canAccessAllInstitutions())->toBeFalse()
        ->and($escalated->canManageAccountOf($this->foreignStudent))->toBeFalse()
        ->and($escalated->can('view', $this->foreignStudent))->toBeFalse()
        ->and($escalated->can('forceDelete', $trashed))->toBeFalse()
        ->and($escalated->can('update', $this->national))->toBeFalse();
});

it('graduates students only and reverts alumni only', function (): void {
    $alumnus = User::factory()->alumni()->create();
    $staff = createStaff();
    $trashed = tap(createUser(Role::Student))->delete();

    expect($this->administrator->can('graduate', $this->student))->toBeTrue()
        ->and($this->administrator->can('graduate', $alumnus))->toBeFalse()
        ->and($this->administrator->can('graduate', $staff))->toBeFalse()
        ->and($this->administrator->can('graduate', $trashed))->toBeFalse()
        ->and($this->administrator->can('graduate', $this->foreignStudent))->toBeFalse()
        ->and($this->administrator->can('revertGraduation', $alumnus))->toBeTrue()
        ->and($this->administrator->can('revertGraduation', $this->student))->toBeFalse()
        ->and($this->national->can('graduate', $this->foreignStudent))->toBeTrue()
        ->and(createUser(Role::Teacher)->can('graduate', $this->student))->toBeFalse();
});

it('lets members see and edit their own profile and administrators the profiles of their institution', function (): void {
    expect($this->student->can('view', $this->student->profile))->toBeTrue()
        ->and($this->student->can('update', $this->student->profile))->toBeTrue()
        ->and($this->student->can('view', $this->foreignStudent->profile))->toBeFalse()
        ->and($this->administrator->can('view', $this->student->profile))->toBeTrue()
        ->and($this->administrator->can('update', $this->student->profile))->toBeTrue()
        ->and($this->administrator->can('view', $this->foreignStudent->profile))->toBeFalse()
        ->and($this->administrator->can('update', $this->foreignStudent->profile))->toBeFalse()
        ->and($this->national->can('update', $this->foreignStudent->profile))->toBeTrue();
});

it('limits faculties and departments to their institution', function (): void {
    $faculty = Faculty::factory()->create();
    $foreignFaculty = Faculty::factory()->forInstitution($this->other)->create();
    $department = Department::factory()->create(['faculty_id' => $faculty->id]);
    $foreignDepartment = Department::factory()->create(['faculty_id' => $foreignFaculty->id]);

    expect($this->administrator->can('view', $faculty))->toBeTrue()
        ->and($this->administrator->can('update', $faculty))->toBeTrue()
        ->and($this->administrator->can('delete', $foreignFaculty))->toBeFalse()
        ->and($this->administrator->can('view', $foreignFaculty))->toBeFalse()
        ->and($this->administrator->can('update', $foreignFaculty))->toBeFalse()
        ->and($this->administrator->can('view', $department))->toBeTrue()
        ->and($this->administrator->can('delete', $department))->toBeTrue()
        ->and($this->administrator->can('view', $foreignDepartment))->toBeFalse()
        ->and($this->administrator->can('update', $foreignDepartment))->toBeFalse()
        ->and($this->administrator->can('delete', $foreignDepartment))->toBeFalse()
        ->and($this->national->can('update', $foreignDepartment))->toBeTrue();
});

it('shows shared causes to everyone but lets only national administrators edit them', function (): void {
    $shared = Cause::factory()->create();
    $local = Cause::factory()->forInstitution(primaryInstitution())->create();
    $foreign = Cause::factory()->forInstitution($this->other)->create();

    expect($this->administrator->can('view', $shared))->toBeTrue()
        ->and($this->administrator->can('update', $shared))->toBeFalse()
        ->and($this->administrator->can('delete', $shared))->toBeFalse()
        ->and($this->administrator->can('update', $local))->toBeTrue()
        ->and($this->administrator->can('delete', $local))->toBeTrue()
        ->and($this->administrator->can('view', $foreign))->toBeFalse()
        ->and($this->administrator->can('update', $foreign))->toBeFalse()
        ->and($this->national->can('update', $shared))->toBeTrue()
        ->and($this->national->can('delete', $foreign))->toBeTrue();
});

it('shows institution administrators their institution\'s audit entries only and keeps untagged entries national', function (): void {
    $own = Activity::query()->forSubject($this->student)->where('event', 'created')->sole();
    $foreign = Activity::query()->forSubject($this->foreignStudent)->where('event', 'created')->sole();
    $platform = Activity::query()->forSubject($this->partner)->where('event', 'created')->sole();

    expect($platform->institution_id)->toBeNull()
        ->and($this->administrator->can('view', $own))->toBeTrue()
        ->and($this->administrator->can('view', $foreign))->toBeFalse()
        ->and($this->administrator->can('view', $platform))->toBeFalse()
        ->and($this->national->can('view', $platform))->toBeTrue()
        ->and($this->national->can('view', $foreign))->toBeTrue();
});

<?php

use App\Enums\Role;
use App\Models\Department;
use App\Models\Faculty;
use Illuminate\Database\UniqueConstraintViolationException;

/*
 * Per-institution uniqueness (contract D6, §3.3): codes, slugs and student or employee numbers are unique inside one
 * institution only; e-mail addresses stay unique platform-wide.
 */

beforeEach(function (): void {
    $this->other = createInstitution();
});

it('allows the same faculty code and slug in two institutions', function (): void {
    $name = ['ar' => 'كلية العلوم والتكنولوجيا', 'fr' => 'Faculté des sciences et de la technologie', 'en' => 'Faculty of Science and Technology'];

    $own = Faculty::factory()->create(['code' => 'FST', 'name' => $name]);
    $foreign = Faculty::factory()->forInstitution($this->other)->create(['code' => 'FST', 'name' => $name]);

    expect($own->slug)->toBe($foreign->slug)
        ->and($own->institution_id)->not->toBe($foreign->institution_id);
});

it('refuses a duplicate faculty code inside one institution', function (): void {
    Faculty::factory()->create(['code' => 'FST']);

    expect(fn () => Faculty::factory()->create(['code' => 'FST']))->toThrow(UniqueConstraintViolationException::class);
});

it('allows the same department code in two institutions but not twice in one', function (): void {
    $own = Faculty::factory()->create();
    $foreign = Faculty::factory()->forInstitution($this->other)->create();

    Department::factory()->create(['faculty_id' => $own->id, 'code' => 'FST-01']);
    Department::factory()->create(['faculty_id' => $foreign->id, 'code' => 'FST-01']);

    expect(Department::withoutInstitutionScope()->where('code', 'FST-01')->count())->toBe(2)
        ->and(fn () => Department::factory()->create(['faculty_id' => $own->id, 'code' => 'FST-01']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('allows the same student number in two institutions but not twice in one', function (): void {
    createUser(Role::Student, profile: ['student_id' => '202447000001']);
    createUser(Role::Student, ['institution_id' => $this->other->id], ['student_id' => '202447000001']);

    expect(fn () => createUser(Role::Student, profile: ['student_id' => '202447000001']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('allows the same employee number in two institutions but not twice in one', function (): void {
    createUser(Role::Teacher, profile: ['employee_id' => 'ENS-0001']);
    createUser(Role::Teacher, ['institution_id' => $this->other->id], ['employee_id' => 'ENS-0001']);

    expect(fn () => createUser(Role::Teacher, profile: ['employee_id' => 'ENS-0001']))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('keeps e-mail addresses unique across institutions', function (): void {
    createUser(Role::Student, ['email' => 'amina@example.com']);

    expect(fn () => createUser(Role::Student, ['email' => 'amina@example.com', 'institution_id' => $this->other->id]))
        ->toThrow(UniqueConstraintViolationException::class);
});

it('lets null codes and numbers repeat', function (): void {
    $faculty = Faculty::factory()->create();

    Department::factory()->count(2)->create(['faculty_id' => $faculty->id, 'code' => null]);
    createUser(Role::Teacher, profile: ['employee_id' => null]);
    createUser(Role::Teacher, profile: ['employee_id' => null]);

    expect(Department::query()->whereNull('code')->count())->toBe(2);
});

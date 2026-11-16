<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

/*
 * BelongsToInstitution (contract §4.1, D7): institution filled on create, writes fenced in member and closed modes,
 * denormalised copies kept in sync, and the rules that move members and faculties between institutions.
 */

/**
 * @param  array<string, mixed>  $attributes
 */
function newFaculty(array $attributes = []): Faculty
{
    return Faculty::query()->create([
        'code' => 'F'.fake()->unique()->numberBetween(100, 99_999),
        'name' => ['ar' => 'كلية الاختبار', 'fr' => 'Faculté de test', 'en' => 'Test faculty'],
        ...$attributes,
    ]);
}

beforeEach(function (): void {
    $this->other = createInstitution();
});

it('fills the member\'s institution on create', function (): void {
    $this->actingAs(createUser(Role::InstitutionAdmin));

    expect(newFaculty()->institution_id)->toBe(primaryInstitution()->id)
        ->and(Cause::factory()->create()->institution_id)->toBe(primaryInstitution()->id);
});

it('fills the institution a national admin switched to on create', function (): void {
    $this->actingAs(createUser(Role::Admin));
    CurrentInstitution::instance()->viewAs($this->other->id);

    expect(newFaculty()->institution_id)->toBe($this->other->id);
});

it('leaves rows created unrestricted without institution unless one is given', function (): void {
    $this->actingAs(createUser(Role::Admin));

    expect(Cause::factory()->create()->institution_id)->toBeNull()
        ->and(newFaculty(['institution_id' => $this->other->id])->institution_id)->toBe($this->other->id);
});

it('refuses a member-mode create into another institution', function (): void {
    $this->actingAs(createUser(Role::InstitutionAdmin));

    expect(fn () => newFaculty(['institution_id' => $this->other->id]))->toThrow(AuthorizationException::class);

    expect(Faculty::withoutInstitutionScope()->where('institution_id', $this->other->id)->exists())->toBeFalse();
});

it('refuses a closed-mode create into any institution', function (): void {
    $this->actingAs(createUser(Role::Partner));

    expect(fn () => Cause::factory()->forInstitution($this->other)->create())->toThrow(AuthorizationException::class);
});

it('refuses a member-mode move to another institution but lets a national view move records', function (): void {
    $cause = Cause::factory()->forInstitution(primaryInstitution())->create();

    $this->actingAs(createUser(Role::InstitutionAdmin));
    expect(fn () => $cause->update(['institution_id' => $this->other->id]))->toThrow(AuthorizationException::class);
    expect($cause->fresh()?->institution_id)->toBe(primaryInstitution()->id);

    $this->actingAs(createUser(Role::Admin));
    CurrentInstitution::instance()->viewAs(primaryInstitution()->id);
    $cause->refresh()->update(['institution_id' => $this->other->id]);

    expect($cause->fresh()?->institution_id)->toBe($this->other->id);
});

it('copies the faculty\'s institution onto its departments', function (): void {
    $faculty = Faculty::factory()->forInstitution($this->other)->create();

    $department = Department::factory()->create(['faculty_id' => $faculty->id, 'institution_id' => primaryInstitution()->id]);

    expect($department->institution_id)->toBe($this->other->id)
        ->and($department->fresh()?->institution_id)->toBe($this->other->id);
});

it('copies the user\'s institution onto the profile', function (): void {
    $student = createUser(Role::Student, ['institution_id' => $this->other->id]);

    expect($student->profile?->institution_id)->toBe($this->other->id);

    $student->profile?->forceFill(['institution_id' => primaryInstitution()->id])->save();

    expect($student->profile?->fresh()?->institution_id)->toBe($this->other->id);
});

it('moves a member: profile synced, old faculty, department and local causes dropped, one audit entry', function (): void {
    $student = createUser(Role::Student);
    $sharedCause = Cause::factory()->create();
    $ownCause = Cause::factory()->forInstitution(primaryInstitution())->create();
    $targetCause = Cause::factory()->forInstitution($this->other)->create();
    $student->causes()->attach([$sharedCause->id, $ownCause->id, $targetCause->id]);
    $from = primaryInstitution()->id;

    $this->actingAs(createUser(Role::Admin));
    $student->update(['institution_id' => $this->other->id]);

    $profile = UserProfile::withoutInstitutionScope()->where('user_id', $student->id)->sole();
    $entry = Activity::query()->forSubject($student)->where('event', User::INSTITUTION_CHANGED_EVENT)->sole();

    expect($profile->institution_id)->toBe($this->other->id)
        ->and($profile->faculty_id)->toBeNull()
        ->and($profile->department_id)->toBeNull()
        ->and($student->causes()->withoutGlobalScopes()->pluck('causes.id')->sort()->values()->all())
        ->toBe(collect([$sharedCause->id, $targetCause->id])->sort()->values()->all())
        ->and($entry->getProperty('from'))->toBe($from)
        ->and($entry->getProperty('to'))->toBe($this->other->id)
        ->and($entry->institution_id)->toBe($this->other->id);
});

it('refuses to move a faculty that has departments or members', function (string $dependent): void {
    $faculty = Faculty::factory()->create();

    match ($dependent) {
        'department' => Department::factory()->create(['faculty_id' => $faculty->id]),
        'member' => createUser(Role::Student, profile: ['faculty_id' => $faculty->id, 'department_id' => null]),
    };

    expect(fn () => $faculty->update(['institution_id' => $this->other->id]))
        ->toThrow(ValidationException::class, __('asr.access.institution_locked'));

    expect($faculty->fresh()?->institution_id)->toBe(primaryInstitution()->id);
})->with(['department', 'member']);

it('moves a faculty without dependents', function (): void {
    $faculty = Faculty::factory()->create();

    $faculty->update(['institution_id' => $this->other->id]);

    expect($faculty->fresh()?->institution_id)->toBe($this->other->id);
});

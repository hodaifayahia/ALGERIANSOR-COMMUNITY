<?php

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Models\UserProfile;
use App\Support\Institutions\CurrentInstitution;

/*
 * InstitutionScope (contract §4.1, D1, D9, D10, D18): an institution's members see only its rows (plus shared causes),
 * a closed-mode user sees none, a national admin switched to an institution sees only it, and code that must cross
 * institutions removes the scope deliberately.
 */

beforeEach(function (): void {
    $this->primary = primaryInstitution();
    $this->other = createInstitution();

    $this->ownFaculty = Faculty::factory()->create();
    $this->foreignFaculty = Faculty::factory()->forInstitution($this->other)->create();
    $this->ownDepartment = Department::factory()->create(['faculty_id' => $this->ownFaculty->id]);
    $this->foreignDepartment = Department::factory()->create(['faculty_id' => $this->foreignFaculty->id]);
    $this->sharedCause = Cause::factory()->create();
    $this->ownCause = Cause::factory()->forInstitution($this->primary)->create();
    $this->foreignCause = Cause::factory()->forInstitution($this->other)->create();
    $this->ownStudent = createUser(Role::Student);
    $this->foreignStudent = createUser(Role::Student, ['institution_id' => $this->other->id]);
    $this->nationalAdmin = createUser(Role::Admin);
    $this->administrator = createUser(Role::InstitutionAdmin);
});

it('shows an institution administrator only the rows of their institution', function (string $model): void {
    $this->actingAs($this->administrator);

    $institutions = $model::query()->pluck('institution_id')->unique()->values()->all();

    expect($institutions)->toBe([$this->primary->id])
        ->and($model::withoutInstitutionScope()->where('institution_id', $this->other->id)->exists())->toBeTrue();
})->with([
    'faculties' => [Faculty::class],
    'departments' => [Department::class],
    'users' => [User::class],
    'profiles' => [UserProfile::class],
]);

it('hides national administrators and members of other institutions from an institution administrator', function (): void {
    $this->actingAs($this->administrator);

    $ids = User::query()->pluck('id');

    expect($ids)->toContain($this->ownStudent->id, $this->administrator->id)
        ->not->toContain($this->foreignStudent->id, $this->nationalAdmin->id)
        ->and(User::withoutInstitutionScope()->whereKey($this->nationalAdmin->id)->exists())->toBeTrue();
});

it('shows shared causes to every institution and local causes to their own only', function (): void {
    $this->actingAs($this->administrator);

    expect(Cause::query()->pluck('id'))
        ->toContain($this->sharedCause->id, $this->ownCause->id)
        ->not->toContain($this->foreignCause->id);
});

it('shows an institution only its own audit entries, never the platform-level ones', function (): void {
    $ownEntry = Activity::query()->forSubject($this->ownFaculty)->firstOrFail();
    $foreignEntry = Activity::query()->forSubject($this->foreignFaculty)->firstOrFail();
    $platformEntry = activity('settings')->event('updated')->log('updated');

    $this->actingAs($this->administrator);

    expect(Activity::query()->pluck('id'))
        ->toContain($ownEntry->id)
        ->not->toContain($foreignEntry->id, $platformEntry?->id);
});

it('shows an institution administrator only their own institution', function (): void {
    $this->actingAs($this->administrator);

    expect(Institution::query()->pluck('id')->all())->toBe([$this->primary->id])
        ->and(Institution::withoutGlobalScopes()->count())->toBe(2);
});

it('qualifies the institution column, so joins of two scoped tables stay unambiguous', function (): void {
    $this->actingAs($this->administrator);

    $count = User::query()
        ->join('user_profiles', 'user_profiles.user_id', '=', 'users.id')
        ->where('user_profiles.institution_id', $this->primary->id)
        ->count();

    expect($count)->toBe(User::query()->has('profile')->count())
        ->and($count)->toBeGreaterThan(0);
});

it('shows a closed-mode user no scoped row, except shared causes', function (): void {
    $this->actingAs(createUser(Role::Partner));

    expect(Faculty::query()->count())->toBe(0)
        ->and(Department::query()->count())->toBe(0)
        ->and(User::query()->count())->toBe(0)
        ->and(UserProfile::query()->count())->toBe(0)
        ->and(Activity::query()->count())->toBe(0)
        ->and(Institution::query()->count())->toBe(0)
        ->and(Cause::query()->pluck('id')->all())->toBe([$this->sharedCause->id]);
});

it('shows a national administrator every institution, or only the one they switched to', function (): void {
    $this->actingAs($this->nationalAdmin);

    expect(Faculty::query()->whereKey([$this->ownFaculty->id, $this->foreignFaculty->id])->count())->toBe(2)
        ->and(User::query()->whereKey($this->nationalAdmin->id)->exists())->toBeTrue();

    CurrentInstitution::instance()->viewAs($this->other->id);

    expect(Faculty::query()->pluck('institution_id')->unique()->all())->toBe([$this->other->id])
        ->and(Cause::query()->pluck('id'))->toContain($this->sharedCause->id, $this->foreignCause->id)->not->toContain($this->ownCause->id)
        ->and(Institution::query()->pluck('id')->all())->toBe([$this->other->id]);
});

it('scopes queries with forInstitution once the institution scope is removed', function (): void {
    $this->actingAs($this->administrator);

    $foreign = Faculty::withoutInstitutionScope()->forInstitution($this->other)->get();

    expect($foreign->modelKeys())->toContain($this->foreignFaculty->id)
        ->and($foreign->pluck('institution_id')->unique()->all())->toBe([$this->other->id])
        ->and($this->foreignFaculty->belongsToInstitution($this->other))->toBeTrue()
        ->and($this->foreignFaculty->belongsToInstitution($this->primary->id))->toBeFalse()
        ->and($this->sharedCause->belongsToInstitution(null))->toBeTrue();
});

it('loads one\'s own institution through the unscoped relation', function (): void {
    $partner = createUser(Role::Partner);
    $this->actingAs($this->ownStudent);

    expect($this->ownStudent->institution()->first()?->is($this->primary))->toBeTrue()
        ->and($this->foreignStudent->institution()->first()?->is($this->other))->toBeTrue()
        ->and($partner->institution_id)->toBeNull();
});

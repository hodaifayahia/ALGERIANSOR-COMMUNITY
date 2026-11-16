<?php

use App\Filament\Admin\Resources\Causes\Pages\EditCause;
use App\Filament\Admin\Resources\Departments\Pages\EditDepartment;
use App\Filament\Admin\Resources\Faculties\Pages\EditFaculty;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\UserProfile;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\Admin\Isolation\Support\TwoInstitutions;

/*
 * Isolation suite (contract §9.3), records changing institution: a national administrator in the "all institutions"
 * view cannot split a department, a faculty or a cause across two institutions (contract D6, D7, D9).
 */

beforeEach(function (): void {
    $this->world = TwoInstitutions::create();
});

it('locks the faculty of a department that has members, so it cannot move to another institution', function (): void {
    $world = $this->world;
    $department = $world->department['a'];
    $sameInstitutionFaculty = CurrentInstitution::instance()->runUnrestricted(fn (): Faculty => Faculty::factory()->forInstitution($world->a)->create(['code' => 'FLL']));
    $this->actingAs($world->national);

    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])
        ->assertFormFieldDisabled('faculty_id')
        ->fillForm(['sort_order' => 7, 'faculty_id' => $sameInstitutionFaculty->id])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])
        ->fillForm(['faculty_id' => $world->faculty['b']->id])
        ->call('save')
        ->assertHasFormErrors(['faculty_id']);

    $department = Department::withoutInstitutionScope()->findOrFail($department->id);

    expect($department->faculty_id)->toBe($world->faculty['a']->id)
        ->and($department->institution_id)->toBe($world->a->id)
        ->and($department->sort_order)->toBe(7)
        ->and(UserProfile::withoutInstitutionScope()->where('department_id', $department->id)->count())->toBeGreaterThan(0);
});

it('offers an existing department only the faculties of its own institution', function (): void {
    $world = $this->world;
    [$empty, $otherFaculty] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        Department::factory()->create([
            'faculty_id' => $world->faculty['a']->id,
            'code' => 'INFO',
            'name' => ['ar' => 'قسم الإعلام الآلي', 'fr' => 'Informatique', 'en' => null],
        ]),
        Faculty::factory()->forInstitution($world->a)->create(['code' => 'FLL']),
    ]);
    CurrentInstitution::instance()->runUnrestricted(fn (): Department => Department::factory()->create([
        'faculty_id' => $world->faculty['b']->id,
        'code' => 'INFO',
        'name' => ['ar' => 'قسم الإعلام الآلي', 'fr' => 'Informatique', 'en' => null],
    ]));
    $this->actingAs($world->national);

    Livewire::test(EditDepartment::class, ['record' => $empty->getRouteKey()])
        ->assertFormFieldEnabled('faculty_id')
        ->fillForm(['faculty_id' => $world->faculty['b']->id])
        ->call('save')
        ->assertHasFormErrors(['faculty_id' => 'in']);

    expect(Department::withoutInstitutionScope()->findOrFail($empty->id)->institution_id)->toBe($world->a->id);

    Livewire::test(EditDepartment::class, ['record' => $empty->getRouteKey()])
        ->fillForm(['faculty_id' => $otherFaculty->id])
        ->call('save')
        ->assertHasNoFormErrors();

    $empty = Department::withoutInstitutionScope()->findOrFail($empty->id);

    expect($empty->faculty_id)->toBe($otherFaculty->id)
        ->and($empty->institution_id)->toBe($world->a->id);
});

it('refuses at model level to move a department to another institution or a department with members to another faculty', function (): void {
    $world = $this->world;
    $sameInstitutionFaculty = CurrentInstitution::instance()->runUnrestricted(fn (): Faculty => Faculty::factory()->forInstitution($world->a)->create(['code' => 'FLL']));
    $empty = CurrentInstitution::instance()->runUnrestricted(fn (): Department => Department::factory()->create(['faculty_id' => $world->faculty['a']->id]));

    CurrentInstitution::instance()->runUnrestricted(function () use ($world, $empty, $sameInstitutionFaculty): void {
        expect(fn () => $empty->update(['faculty_id' => $world->faculty['b']->id]))->toThrow(ValidationException::class)
            ->and(fn () => $world->department['a']->update(['faculty_id' => $sameInstitutionFaculty->id]))->toThrow(ValidationException::class);

        $empty->refresh()->update(['faculty_id' => $sameInstitutionFaculty->id]);
    });

    expect(Department::withoutInstitutionScope()->findOrFail($empty->id))
        ->faculty_id->toBe($sameInstitutionFaculty->id)
        ->institution_id->toBe($world->a->id)
        ->and(Department::withoutInstitutionScope()->findOrFail($world->department['a']->id)->faculty_id)->toBe($world->faculty['a']->id);
});

it('counts the members of a department whatever the viewer institution view, so B cannot delete what A profiles use', function (): void {
    $world = $this->world;
    $department = CurrentInstitution::instance()->runUnrestricted(fn (): Department => Department::factory()->create(['faculty_id' => $world->faculty['b']->id]));
    DB::table('user_profiles')->where('user_id', $world->student['a']->id)->update(['department_id' => $department->id]);

    $this->actingAs($world->admin['b']);
    CurrentInstitution::instance()->restrictTo($world->b->id);

    expect($department->hasMembers())->toBeTrue()
        ->and($world->admin['b']->can('delete', $department))->toBeFalse();

    $world->viewAsNational($world->b);

    expect($world->national->can('delete', $department))->toBeFalse();
});

it('moves an empty faculty to an institution that already uses its slug without a database error', function (): void {
    $world = $this->world;
    $name = ['ar' => 'كلية العلوم', 'fr' => 'Faculté des sciences', 'en' => null];
    [$existing, $misplaced, $free] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        Faculty::factory()->forInstitution($world->a)->create(['code' => 'FS', 'name' => $name]),
        Faculty::factory()->forInstitution($world->b)->create(['code' => 'FS2', 'name' => $name]),
        Faculty::factory()->forInstitution($world->b)->create(['code' => 'FM', 'name' => ['ar' => 'كلية الطب', 'fr' => 'Faculté de médecine', 'en' => null]]),
    ]);
    $this->actingAs($world->national);

    expect($misplaced->slug)->toBe($existing->slug);

    Livewire::test(EditFaculty::class, ['record' => $misplaced->getRouteKey()])
        ->fillForm(['institution_id' => $world->a->id])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditFaculty::class, ['record' => $free->getRouteKey()])
        ->fillForm(['institution_id' => $world->a->id])
        ->call('save')
        ->assertHasNoFormErrors();

    $misplaced = Faculty::withoutInstitutionScope()->findOrFail($misplaced->id);

    expect($misplaced->institution_id)->toBe($world->a->id)
        ->and($misplaced->slug)->toBe($existing->slug.'-1')
        ->and(Faculty::withoutInstitutionScope()->findOrFail($free->id))
        ->institution_id->toBe($world->a->id)
        ->slug->toBe('faculte-de-medecine');
});

it('refuses to give a cause chosen by members of another institution to an institution', function (): void {
    $world = $this->world;
    $world->student['a']->causes()->attach($world->sharedCause);
    $this->actingAs($world->national);

    Livewire::test(EditCause::class, ['record' => $world->sharedCause->getRouteKey()])
        ->fillForm(['institution_id' => $world->b->id])
        ->call('save')
        ->assertHasFormErrors(['institution_id']);

    Livewire::test(EditCause::class, ['record' => $world->cause['a']->getRouteKey()])
        ->fillForm(['institution_id' => $world->b->id])
        ->call('save')
        ->assertHasNoFormErrors();

    $world->student['a']->causes()->attach($world->cause['a']);

    Livewire::test(EditCause::class, ['record' => $world->cause['a']->getRouteKey()])
        ->fillForm(['institution_id' => $world->a->id])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditCause::class, ['record' => $world->cause['a']->getRouteKey()])
        ->fillForm(['institution_id' => $world->b->id])
        ->call('save')
        ->assertHasFormErrors(['institution_id']);

    expect(Cause::withoutInstitutionScope()->findOrFail($world->sharedCause->id)->institution_id)->toBeNull()
        ->and(Cause::withoutInstitutionScope()->findOrFail($world->cause['a']->id)->institution_id)->toBe($world->a->id)
        ->and(DB::table('cause_user')->where('user_id', $world->student['a']->id)->count())->toBe(2);
});

it('lets a shared cause chosen only by members of B become a local cause of B', function (): void {
    $world = $this->world;
    $world->student['b']->causes()->attach($world->sharedCause);
    $this->actingAs($world->national);

    Livewire::test(EditCause::class, ['record' => $world->sharedCause->getRouteKey()])
        ->fillForm(['institution_id' => $world->b->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Cause::withoutInstitutionScope()->findOrFail($world->sharedCause->id)->institution_id)->toBe($world->b->id);
});

it('keeps the Sustainable Development Goals shared', function (): void {
    $world = $this->world;
    $sdg = CurrentInstitution::instance()->runUnrestricted(fn (): Cause => Cause::factory()->sdg(13)->create());
    $this->actingAs($world->national);

    Livewire::test(EditCause::class, ['record' => $sdg->getRouteKey()])
        ->fillForm(['institution_id' => $world->b->id])
        ->call('save')
        ->assertHasFormErrors(['institution_id']);

    expect(Cause::withoutInstitutionScope()->findOrFail($sdg->id)->institution_id)->toBeNull();
});

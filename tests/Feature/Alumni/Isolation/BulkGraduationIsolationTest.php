<?php

use App\Actions\Members\GraduateMember;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Models\Activity;
use App\Models\Institution;
use App\Models\User;
use App\Notifications\Members\MemberGraduated;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
 * Bulk graduation never crosses institutions (contract §9.3, T6): an institution administrator of A who selects
 * students of A and of B graduates A's students only; a national administrator switched to B graduates B's only.
 * Every record is also authorised on its own (UserPolicy::graduate), behind the institution scope.
 */

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2026-11-16 10:00', 'Africa/Algiers'));
    Notification::fake();

    $this->institutionB = createInstitution();

    // Created before anyone signs in: member-mode writes are fenced to the signed-in member's institution.
    $this->studentsOfA = User::factory()->student()->count(2)->create();
    $this->studentsOfB = User::factory()->forInstitution($this->institutionB)->student()->count(2)->create();
});

/**
 * @param  Collection<int, User>  $students
 */
function expectStillStudents(Collection $students): void
{
    $students->each(fn (User $student) => expect(User::withoutInstitutionScope()->find($student->id)?->isAlumni())->toBeFalse());

    expect(Activity::withoutGlobalScopes()->where('event', GraduateMember::EVENT)->whereIn('subject_id', $students->modelKeys())->exists())->toBeFalse();
    Notification::assertNotSentTo($students, MemberGraduated::class);
}

it('skips the students of another institution selected by an institution administrator', function (): void {
    $institutionAdminOfA = createUser(Role::InstitutionAdmin);
    $this->actingAs($institutionAdminOfA);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords($this->studentsOfA)
        ->assertCanNotSeeTableRecords($this->studentsOfB)
        ->selectTableRecords([...$this->studentsOfA->modelKeys(), ...$this->studentsOfB->modelKeys()])
        ->callAction(TestAction::make('graduate')->table()->bulk(), data: ['graduation_year' => 2026])
        ->assertHasNoFormErrors()
        ->assertNotified(__('alumni.actions.graduate.bulk_success', ['count' => 2]));

    $this->studentsOfA->each(fn (User $student) => expect($student->fresh()->profile->member_type)->toBe(MemberType::Alumni));

    expectStillStudents($this->studentsOfB);
});

it('refuses each foreign record even when the scope is bypassed', function (): void {
    $institutionAdminOfA = createUser(Role::InstitutionAdmin);
    $studentOfB = $this->studentsOfB->first();

    expect(Gate::forUser($institutionAdminOfA)->allows('graduate', $studentOfB))->toBeFalse()
        ->and(fn () => app(GraduateMember::class)->handle($studentOfB, 2026, $institutionAdminOfA))
        ->toThrow(AuthorizationException::class);

    expectStillStudents($this->studentsOfB);
});

it('graduates only the students of the institution a national administrator switched to', function (): void {
    $nationalAdmin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($nationalAdmin);
    session()->put(CurrentInstitution::SESSION_KEY, $this->institutionB->id);
    CurrentInstitution::instance()->viewAs($this->institutionB->id);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords($this->studentsOfB)
        ->assertCanNotSeeTableRecords($this->studentsOfA)
        ->selectTableRecords([...$this->studentsOfA->modelKeys(), ...$this->studentsOfB->modelKeys()])
        ->callAction(TestAction::make('graduate')->table()->bulk(), data: ['graduation_year' => 2026])
        ->assertNotified(__('alumni.actions.graduate.bulk_success', ['count' => 2]));

    $this->studentsOfB->each(fn (User $student) => expect(User::withoutInstitutionScope()->find($student->id)?->isAlumni())->toBeTrue());

    expectStillStudents($this->studentsOfA);

    expect(Activity::withoutGlobalScopes()->where('event', GraduateMember::EVENT)->pluck('institution_id')->unique()->all())
        ->toBe([$this->institutionB->id]);
});

it('lets a national administrator viewing every institution graduate students of both', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ListUsers::class)
        ->selectTableRecords([...$this->studentsOfA->modelKeys(), ...$this->studentsOfB->modelKeys()])
        ->callAction(TestAction::make('graduate')->table()->bulk(), data: ['graduation_year' => 2026])
        ->assertNotified(__('alumni.actions.graduate.bulk_success', ['count' => 4]));

    expect(Activity::withoutGlobalScopes()->where('event', GraduateMember::EVENT)->pluck('institution_id')->unique()->sort()->values()->all())
        ->toBe([Institution::primaryId(), $this->institutionB->id]);
});

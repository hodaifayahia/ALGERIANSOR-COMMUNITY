<?php

use App\Actions\Members\GraduateMember;
use App\Actions\Members\RevertGraduation;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Actions\GraduateBulkAction;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\Pages\ViewUser;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Models\Activity;
use App\Models\User;
use App\Notifications\Members\MemberGraduated;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
 * Graduation actions of the users resource (GraduateAction, GraduateBulkAction, RevertGraduationAction).
 */

beforeEach(function (): void {
    $this->travelTo(Carbon::parse('2026-11-16 10:00', 'Africa/Algiers'));
    Notification::fake();
});

describe('as a national administrator', function (): void {
    beforeEach(function (): void {
        $this->admin = User::factory()->admin()->withTwoFactor()->create();
        $this->actingAs($this->admin);
    });

    it('graduates a student from the users table with the chosen year', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('graduate')->table($student), data: ['graduation_year' => 2025])
            ->assertHasNoFormErrors()
            ->assertNotified(__('alumni.actions.graduate.success'));

        expect($student->fresh()->profile)
            ->member_type->toBe(MemberType::Alumni)
            ->graduation_year->toBe(2025)
            ->graduated_by->toBe($this->admin->id);

        Notification::assertSentTo($student, MemberGraduated::class);
    });

    it('proposes the default graduation year', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->mountAction(TestAction::make('graduate')->table($student))
            ->assertActionDataSet(['graduation_year' => 2026])
            ->callMountedAction()
            ->assertHasNoFormErrors();

        expect($student->fresh()->profile->graduation_year)->toBe(2026);
    });

    it('requires a graduation year among the offered ones', function (?int $year, string $rule): void {
        $student = createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('graduate')->table($student), data: ['graduation_year' => $year])
            ->assertHasFormErrors(['graduation_year' => $rule]);

        expect($student->fresh()->isAlumni())->toBeFalse();
        Notification::assertNothingSent();
    })->with([
        'missing' => [null, 'required'],
        'not offered' => [1990, 'in'],
    ]);

    it('graduates from the member page and keeps the page', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(ViewUser::class, ['record' => $student->getRouteKey()])
            ->callAction('graduate', data: ['graduation_year' => 2026])
            ->assertHasNoFormErrors()
            ->assertNoRedirect();

        expect($student->fresh()->isAlumni())->toBeTrue();
    });

    it('reloads the edit page after a graduation so the form never saves the former member type', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->callAction('graduate', data: ['graduation_year' => 2026])
            ->assertHasNoFormErrors()
            ->assertRedirect(UserResource::getUrl('edit', ['record' => $student]));

        expect($student->fresh()->isAlumni())->toBeTrue();
    });

    it('reverts a graduation from the member page', function (): void {
        $alumnus = User::factory()->alumni(2024)->create();

        Livewire::test(ViewUser::class, ['record' => $alumnus->getRouteKey()])
            ->assertActionVisible('revertGraduation')
            ->assertActionHidden('graduate')
            ->callAction('revertGraduation')
            ->assertNotified(__('alumni.actions.revert.success'));

        expect($alumnus->fresh()->profile)
            ->member_type->toBe(MemberType::Student)
            ->graduation_year->toBeNull();

        expect(Activity::query()->where('event', RevertGraduation::EVENT)->where('subject_id', $alumnus->id)->exists())->toBeTrue();
    });

    it('offers graduation to students only and the reversal to alumni only', function (): void {
        $student = createUser(Role::Student);
        $alumnus = User::factory()->alumni(2024)->create();
        $teacher = createUser(Role::Teacher);
        $staff = createStaff();

        Livewire::test(ListUsers::class)
            ->assertActionVisible(TestAction::make('graduate')->table($student))
            ->assertActionHidden(TestAction::make('revertGraduation')->table($student))
            ->assertActionHidden(TestAction::make('graduate')->table($alumnus))
            ->assertActionVisible(TestAction::make('revertGraduation')->table($alumnus))
            ->assertActionHidden(TestAction::make('graduate')->table($teacher))
            ->assertActionHidden(TestAction::make('revertGraduation')->table($teacher))
            ->assertActionHidden(TestAction::make('graduate')->table($staff))
            ->assertActionHidden(TestAction::make('graduate')->table($this->admin));
    });

    it('does not offer graduation for a deleted student', function (): void {
        $student = createUser(Role::Student);
        $student->delete();

        Livewire::test(ViewUser::class, ['record' => $student->getRouteKey()])
            ->assertActionHidden('graduate');
    });

    it('graduates the students of a bulk selection and skips the other accounts', function (): void {
        $students = User::factory()->student()->count(2)->create();
        $teacher = createUser(Role::Teacher);
        $alumnus = User::factory()->alumni(2024)->create();

        Livewire::test(ListUsers::class)
            ->selectTableRecords([...$students->modelKeys(), $teacher->id, $alumnus->id])
            ->callAction(TestAction::make('graduate')->table()->bulk(), data: ['graduation_year' => 2025])
            ->assertHasNoFormErrors()
            ->assertNotified(__('alumni.actions.graduate.bulk_partial', ['graduated' => 2, 'skipped' => 2]));

        $students->each(fn (User $student) => expect($student->fresh()->profile)
            ->member_type->toBe(MemberType::Alumni)
            ->graduation_year->toBe(2025));

        expect($teacher->fresh()->profile->member_type)->toBe(MemberType::Teacher)
            ->and($alumnus->fresh()->profile->graduation_year)->toBe(2024)
            ->and(Activity::query()->where('event', GraduateMember::EVENT)->pluck('subject_id')->sort()->values()->all())
            ->toBe($students->modelKeys());

        Notification::assertSentTo($students, MemberGraduated::class);
        Notification::assertNotSentTo([$teacher, $alumnus], MemberGraduated::class);
    });

    it('summarises a bulk graduation in which every account was graduated', function (): void {
        $students = User::factory()->student()->count(3)->create();

        Livewire::test(ListUsers::class)
            ->selectTableRecords($students->modelKeys())
            ->callAction(TestAction::make('graduate')->table()->bulk(), data: ['graduation_year' => 2026])
            ->assertNotified(__('alumni.actions.graduate.bulk_success', ['count' => 3]));

        expect(User::query()->whereKey($students->modelKeys())->get()->every(fn (User $user): bool => $user->isAlumni()))->toBeTrue();
    });

    it('says so when nobody in the bulk selection could be graduated', function (): void {
        $teacher = createUser(Role::Teacher);

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$teacher->id])
            ->callAction(TestAction::make('graduate')->table()->bulk(), data: ['graduation_year' => 2026])
            ->assertNotified(__('alumni.actions.graduate.bulk_none'));

        expect($teacher->fresh()->profile->member_type)->toBe(MemberType::Teacher);
        Notification::assertNothingSent();
    });

    it('authorises each record of the bulk graduation, in chunks', function (): void {
        $action = GraduateBulkAction::make();

        expect($action->shouldAuthorizeIndividualRecords())->toBeTrue()
            ->and($action->getSelectedRecordsChunkSize())->toBe(GraduateBulkAction::CHUNK_SIZE)
            ->and($action->getName())->toBe('graduate');
    });
});

describe('as an institution administrator', function (): void {
    beforeEach(function (): void {
        $this->institutionAdmin = createUser(Role::InstitutionAdmin);
    });

    it('graduates a student of the institution', function (): void {
        $student = createUser(Role::Student);
        $this->actingAs($this->institutionAdmin);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('graduate')->table($student), data: ['graduation_year' => 2026])
            ->assertHasNoFormErrors();

        expect($student->fresh()->profile)
            ->member_type->toBe(MemberType::Alumni)
            ->graduated_by->toBe($this->institutionAdmin->id);
    });

    it('bulk-graduates the students of the institution and skips the other administrators', function (): void {
        $students = User::factory()->student()->count(2)->create();
        $otherInstitutionAdmin = createUser(Role::InstitutionAdmin);
        $this->actingAs($this->institutionAdmin);

        Livewire::test(ListUsers::class)
            ->selectTableRecords([...$students->modelKeys(), $otherInstitutionAdmin->id, $this->institutionAdmin->id])
            ->callAction(TestAction::make('graduate')->table()->bulk(), data: ['graduation_year' => 2026])
            ->assertNotified(__('alumni.actions.graduate.bulk_partial', ['graduated' => 2, 'skipped' => 2]));

        $students->each(fn (User $student) => expect($student->fresh()->isAlumni())->toBeTrue());

        expect($otherInstitutionAdmin->fresh()->profile->member_type)->toBe(MemberType::Staff)
            ->and($this->institutionAdmin->fresh()->profile->member_type)->toBe(MemberType::Staff);
    });

    it('cannot use the graduation actions without the permission', function (): void {
        $student = createUser(Role::Student);
        $alumnus = User::factory()->alumni(2024)->create();
        $this->institutionAdmin->roles()->first()->revokePermissionTo('Graduate:User');
        $this->actingAs($this->institutionAdmin->fresh());

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('graduate')->table($student))
            ->assertActionHidden(TestAction::make('revertGraduation')->table($alumnus))
            ->assertActionHidden(TestAction::make('graduate')->table()->bulk());
    });
});

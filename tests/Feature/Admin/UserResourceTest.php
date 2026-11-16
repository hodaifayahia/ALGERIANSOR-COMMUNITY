<?php

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\Pages\ViewUser;
use App\Filament\Admin\Resources\Users\RelationManagers\ActivitiesRelationManager;
use App\Filament\Admin\Resources\Users\Support\AccountAccess;
use App\Filament\Admin\Resources\Users\Support\AccountStatusWorkflow;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Exports\UserExporter;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\Department;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Admin\TeacherAccountRejected;
use App\Notifications\Auth\QueuedResetPassword;
use Carbon\Carbon;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ExportAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\Exports\Models\Export;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\Models\Role as PermissionRole;
use STS\FilamentImpersonate\Facades\Impersonation;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * A media cell member to whom the role editor delegated the given user permissions (none by default).
 *
 * @param  list<string>  $permissions
 */
function mediaCellMemberWithUserPermissions(array $permissions): User
{
    PermissionRole::findByName(Role::MediaCell->value, 'web')->givePermissionTo($permissions);

    return createUser(Role::MediaCell);
}

beforeEach(function (): void {
    $this->admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($this->admin);
});

describe('list', function (): void {
    it('lists members with their role, member type and status', function (): void {
        $teacher = createUser(Role::Teacher);
        $student = createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$teacher, $student])
            ->assertTableColumnStateSet('status', AccountStatus::Active, record: $teacher)
            ->assertTableColumnStateSet('profile.member_type', MemberType::Teacher, record: $teacher)
            ->assertTableColumnStateSet('roles_list', [Role::Student], record: $student);
    });

    it('searches by Arabic name, Latin name, e-mail, student id and employee id', function (string $field): void {
        $teacher = createUser(Role::Teacher, ['name' => 'Karima Tiqrarine', 'name_ar' => 'كريمة تيقرارين', 'email' => 'karima.tiqrarine@univ-ghardaia.dz'], ['employee_id' => 'ENS-77881']);
        $student = createUser(Role::Student, ['name' => 'Yacine Ouled Naceur', 'name_ar' => 'ياسين أولاد ناصر', 'email' => 'yacine.ouled-naceur@univ-ghardaia.dz'], ['student_id' => '202347000999']);

        $search = match ($field) {
            'name_ar' => 'تيقرارين',
            'name' => 'Tiqrarine',
            'email' => 'karima.tiqrarine@',
            'employee_id' => 'ENS-77881',
        };

        Livewire::test(ListUsers::class)
            ->searchTable($search)
            ->assertCanSeeTableRecords([$teacher])
            ->assertCanNotSeeTableRecords([$student, $this->admin]);
    })->with(['name_ar', 'name', 'email', 'employee_id']);

    it('finds members from the global search by Arabic name', function (): void {
        $teacher = createUser(Role::Teacher, ['name_ar' => 'حورية تيقرارين', 'name' => 'Houria Tiqrarine']);

        $results = UserResource::getGlobalSearchResults('تيقرارين');

        expect($results)->toHaveCount(1)
            ->and($results->first()?->url)->toBe(UserResource::getUrl('view', ['record' => $teacher]));
    });

    it('finds students by student id', function (): void {
        $student = createUser(Role::Student, [], ['student_id' => '202347000999']);
        $other = createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->searchTable('202347000999')
            ->assertCanSeeTableRecords([$student])
            ->assertCanNotSeeTableRecords([$other]);
    });

    it('filters by role, status, member type and level', function (): void {
        $teacher = createUser(Role::Teacher);
        $pending = User::factory()->teacher()->pending()->create();
        $student = createUser(Role::Student, [], ['level' => AcademicLevel::M1]);
        $staff = createStaff();
        $mediaCell = createUser(Role::MediaCell);

        Livewire::test(ListUsers::class)
            ->filterTable('role', Role::Teacher->value)
            ->assertCanSeeTableRecords([$teacher, $pending])
            ->assertCanNotSeeTableRecords([$student, $staff, $this->admin])
            ->resetTableFilters()
            ->filterTable('role', Role::MediaCell->value)
            ->assertCanSeeTableRecords([$mediaCell])
            ->assertCanNotSeeTableRecords([$student, $teacher])
            ->resetTableFilters()
            ->filterTable('status', AccountStatus::Pending->value)
            ->assertCanSeeTableRecords([$pending])
            ->assertCanNotSeeTableRecords([$teacher, $student])
            ->resetTableFilters()
            ->filterTable('member_type', MemberType::Staff->value)
            ->assertCanSeeTableRecords([$staff, $this->admin])
            ->assertCanNotSeeTableRecords([$teacher, $student])
            ->resetTableFilters()
            ->filterTable('level', AcademicLevel::M1->value)
            ->assertCanSeeTableRecords([$student])
            ->assertCanNotSeeTableRecords([$teacher, $staff]);
    });

    it('filters by faculty and department', function (): void {
        $department = Department::factory()->create();
        $otherDepartment = Department::factory()->create(['faculty_id' => $department->faculty_id]);
        $inDepartment = createUser(Role::Student, [], ['faculty_id' => $department->faculty_id, 'department_id' => $department->id]);
        $inFaculty = createUser(Role::Student, [], ['faculty_id' => $department->faculty_id, 'department_id' => $otherDepartment->id]);
        $elsewhere = createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->filterTable('faculty', $department->faculty_id)
            ->assertCanSeeTableRecords([$inDepartment, $inFaculty])
            ->assertCanNotSeeTableRecords([$elsewhere])
            ->resetTableFilters()
            ->filterTable('department', $department->id)
            ->assertCanSeeTableRecords([$inDepartment])
            ->assertCanNotSeeTableRecords([$inFaculty, $elsewhere]);
    });

    it('filters by e-mail verification and shows deleted members on demand', function (): void {
        $unverified = User::factory()->student()->unverified()->create();
        $deleted = createUser(Role::Student);
        $deleted->delete();

        Livewire::test(ListUsers::class)
            ->assertCanNotSeeTableRecords([$deleted])
            ->filterTable('email_verified_at', false)
            ->assertCanSeeTableRecords([$unverified])
            ->assertCanNotSeeTableRecords([$this->admin])
            ->resetTableFilters()
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$deleted])
            ->assertCanNotSeeTableRecords([$this->admin, $unverified]);
    });

    it('groups members in tabs', function (string $tab, Closure $expected): void {
        $members = [
            'teacher' => createUser(Role::Teacher),
            'pending' => User::factory()->teacher()->pending()->create(),
            'student' => createUser(Role::Student),
            'staff' => createStaff(),
            'suspended' => User::factory()->student()->suspended()->create(),
        ];

        $visible = $expected($members);

        Livewire::test(ListUsers::class)
            ->set('activeTab', $tab)
            ->assertCanSeeTableRecords($visible)
            ->assertCanNotSeeTableRecords(collect($members)->reject(fn (User $member): bool => in_array($member, $visible, true))->values());
    })->with([
        'pending' => ['pending', fn (array $members): array => [$members['pending']]],
        'teachers' => ['teachers', fn (array $members): array => [$members['teacher'], $members['pending']]],
        'students' => ['students', fn (array $members): array => [$members['student'], $members['suspended']]],
        'staff' => ['staff', fn (array $members): array => [$members['staff']]],
        'suspended' => ['suspended', fn (array $members): array => [$members['suspended']]],
    ]);

    it('counts pending accounts in the tab and in the navigation badge', function (): void {
        User::factory()->teacher()->pending()->count(3)->create();
        $rejected = User::factory()->teacher()->rejected()->create();

        expect(UserResource::getNavigationBadge())->toBe('3');

        $tabs = Livewire::test(ListUsers::class)->instance()->getTabs();

        expect($tabs['pending']->getBadge())->toBe('3')
            ->and($rejected->refresh()->status)->toBe(AccountStatus::Rejected);
    });

    it('hides the navigation badge when nothing is pending', function (): void {
        expect(UserResource::getNavigationBadge())->toBeNull();
    });
});

describe('approval', function (): void {
    it('approves a pending account, records the decision and notifies the member', function (): void {
        Notification::fake();
        $pending = User::factory()->teacher()->pending()->create();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('approve')->table($pending))
            ->assertHasNoErrors()
            ->assertNotified(__('admin.users.actions.approve.success'));

        expect($pending->refresh())
            ->status->toBe(AccountStatus::Active)
            ->approved_by->toBe($this->admin->id)
            ->approved_at->not->toBeNull();

        Notification::assertSentTo($pending, TeacherAccountApproved::class);

        $activity = Activity::query()->where('event', 'approved')->sole();

        expect($activity->subject_id)->toBe($pending->id)
            ->and($activity->causer_id)->toBe($this->admin->id)
            ->and($activity->attribute_changes?->get('old'))->toBe(['status' => 'pending'])
            ->and(Activity::query()->where('event', 'updated')->where('subject_id', $pending->id)->exists())->toBeFalse();
    });

    it('rejects a pending account with a reason sent to the member', function (): void {
        Notification::fake();
        $pending = User::factory()->teacher()->pending()->create();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('reject')->table($pending), data: ['reason' => 'لم نتمكن من التحقق من الرقم الوظيفي.'])
            ->assertHasNoFormErrors();

        expect($pending->refresh())
            ->status->toBe(AccountStatus::Rejected)
            ->status_reason->toBe('لم نتمكن من التحقق من الرقم الوظيفي.');

        Notification::assertSentTo($pending, TeacherAccountRejected::class, fn (TeacherAccountRejected $notification): bool => $notification->reason === 'لم نتمكن من التحقق من الرقم الوظيفي.');

        expect(Activity::query()->where('event', 'rejected')->sole()->getProperty('reason'))->toBe('لم نتمكن من التحقق من الرقم الوظيفي.');
    });

    it('requires a reason to reject an account', function (): void {
        Notification::fake();
        $pending = User::factory()->teacher()->pending()->create();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('reject')->table($pending), data: ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        expect($pending->refresh()->status)->toBe(AccountStatus::Pending);
        Notification::assertNothingSent();
    });

    it('offers approve and reject only for pending accounts', function (): void {
        $active = createUser(Role::Teacher);
        $pending = User::factory()->teacher()->pending()->create();

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('approve')->table($active))
            ->assertActionHidden(TestAction::make('reject')->table($active))
            ->assertActionVisible(TestAction::make('approve')->table($pending))
            ->assertActionVisible(TestAction::make('reject')->table($pending));
    });

    it('approves only the pending accounts of a bulk selection', function (): void {
        Notification::fake();
        $pending = User::factory()->teacher()->pending()->count(2)->create();
        $suspended = User::factory()->teacher()->suspended()->create();

        Livewire::test(ListUsers::class)
            ->selectTableRecords([...$pending->modelKeys(), $suspended->id])
            ->callAction(TestAction::make('approveSelected')->table()->bulk());

        $pending->each(fn (User $member) => expect($member->refresh()->status)->toBe(AccountStatus::Active));

        expect($suspended->refresh()->status)->toBe(AccountStatus::Suspended);
        Notification::assertSentTo($pending, TeacherAccountApproved::class);
        Notification::assertNotSentTo($suspended, TeacherAccountApproved::class);
    });
});

describe('suspension', function (): void {
    it('suspends an active account with a reason and reactivates it', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(ViewUser::class, ['record' => $student->getRouteKey()])
            ->callAction('suspend', data: ['reason' => 'مخالفة ميثاق المجتمع.'])
            ->assertHasNoFormErrors();

        expect($student->refresh())
            ->status->toBe(AccountStatus::Suspended)
            ->status_reason->toBe('مخالفة ميثاق المجتمع.');

        Livewire::test(ViewUser::class, ['record' => $student->getRouteKey()])
            ->callAction('reactivate', data: ['reason' => 'انتهت مدة التعليق.'])
            ->assertHasNoFormErrors();

        expect($student->refresh())
            ->status->toBe(AccountStatus::Active)
            ->status_reason->toBeNull();

        expect(Activity::query()->where('subject_id', $student->id)->pluck('event')->all())
            ->toContain('suspended', 'reactivated');
    });

    it('requires a reason to suspend an account', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('suspend')->table($student), data: ['reason' => ''])
            ->assertHasFormErrors(['reason' => 'required']);

        expect($student->refresh()->status)->toBe(AccountStatus::Active);
    });

    it('never offers to suspend your own account or a pending one', function (): void {
        $pending = User::factory()->teacher()->pending()->create();

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('suspend')->table($this->admin))
            ->assertActionHidden(TestAction::make('suspend')->table($pending))
            ->assertActionHidden(TestAction::make('reactivate')->table($pending));
    });

    it('suspends a bulk selection except your own account', function (): void {
        $students = new EloquentCollection([createUser(Role::Student), createUser(Role::Student)]);

        Livewire::test(ListUsers::class)
            ->selectTableRecords([...$students->modelKeys(), $this->admin->id])
            ->callAction(TestAction::make('suspendSelected')->table()->bulk(), data: ['reason' => 'تعليق احترازي.']);

        $students->each(fn (User $member) => expect($member->refresh()->status)->toBe(AccountStatus::Suspended));
        expect($this->admin->refresh()->status)->toBe(AccountStatus::Active);
    });

    it('reactivates a rejected account as an approval and notifies the member', function (): void {
        Notification::fake();
        $rejected = User::factory()->teacher()->rejected()->create();

        Livewire::test(ViewUser::class, ['record' => $rejected->getRouteKey()])
            ->assertActionVisible('reactivate')
            ->callAction('reactivate')
            ->assertHasNoFormErrors();

        expect($rejected->refresh())
            ->status->toBe(AccountStatus::Active)
            ->status_reason->toBeNull()
            ->approved_by->toBe($this->admin->id)
            ->approved_at->not->toBeNull();

        Notification::assertSentTo($rejected, TeacherAccountApproved::class);

        expect(Activity::query()->where('event', 'reactivated')->sole())
            ->subject_id->toBe($rejected->id)
            ->causer_id->toBe($this->admin->id);
    });

    it('leaves rejected accounts to members who may approve accounts', function (): void {
        $delegate = mediaCellMemberWithUserPermissions(['ViewAny:User', 'View:User', 'Update:User']);
        $rejected = User::factory()->teacher()->rejected()->create();
        $suspended = User::factory()->student()->suspended()->create();
        $this->actingAs($delegate);

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('reactivate')->table($rejected))
            ->assertActionVisible(TestAction::make('reactivate')->table($suspended));

        expect(fn () => app(AccountStatusWorkflow::class)->reactivate($rejected, $delegate))
            ->toThrow(HttpException::class);

        expect($rejected->refresh()->status)->toBe(AccountStatus::Rejected);
    });
});

describe('impersonation', function (): void {
    it('signs in as an active member and lands on their home page', function (): void {
        $teacher = createUser(Role::Teacher);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('impersonate')->table($teacher))
            ->assertRedirect($teacher->homeUrl());

        expect(auth()->id())->toBe($teacher->id)
            ->and(Impersonation::isImpersonating())->toBeTrue()
            ->and(Activity::query()->where('event', 'impersonation_started')->sole())
            ->subject_id->toBe($teacher->id)
            ->causer_id->toBe($this->admin->id);
    });

    it('shows the way back in the member panel', function (): void {
        $teacher = createUser(Role::Teacher);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('impersonate')->table($teacher));

        $this->get('/teacher')
            ->assertOk()
            ->assertSee(__('admin.impersonation.banner'))
            ->assertSee(route('filament-impersonate.leave'), false);

        $this->get(route('filament-impersonate.leave'))->assertRedirect();

        expect(auth()->id())->toBe($this->admin->id)
            ->and(Activity::query()->where('event', 'impersonation_ended')->exists())->toBeTrue();
    });

    it('forgets the password confirmation when signing in as a member and back', function (): void {
        $teacher = User::factory()->teacher()->withTwoFactor()->create();
        session(['auth.password_confirmed_at' => now()->unix()]);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('impersonate')->table($teacher));

        expect(auth()->id())->toBe($teacher->id)
            ->and(session()->has('auth.password_confirmed_at'))->toBeFalse();

        // The member's two-factor secrets still require the member's password.
        $this->get(route('two-factor.recovery-codes'))->assertRedirect(route('password.confirm'));
        $this->get(route('two-factor.secret-key'))->assertRedirect(route('password.confirm'));
        $this->delete(route('two-factor.disable'))->assertRedirect(route('password.confirm'));

        expect($teacher->refresh()->two_factor_secret)->not->toBeNull();

        session(['auth.password_confirmed_at' => now()->unix()]);

        $this->get(route('filament-impersonate.leave'))->assertRedirect();

        expect(auth()->id())->toBe($this->admin->id)
            ->and(session()->has('auth.password_confirmed_at'))->toBeFalse();
    });

    it('records the administrator behind the changes made while signed in as a member', function (): void {
        $student = createUser(Role::Student, ['name_ar' => 'ليلى بن يوسف']);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('impersonate')->table($student));

        $student->refresh()->update(['name_ar' => 'ليلى بن يوسف حمودة']);

        expect(Activity::query()->forSubject($student)->where('event', 'updated')->sole())
            ->causer_id->toBe($student->id)
            ->getProperty('impersonated_by')->toBe($this->admin->id);

        $this->get(route('filament-impersonate.leave'))->assertRedirect();

        $student->refresh()->update(['name_ar' => 'ليلى بن يوسف']);

        expect(Activity::query()->forSubject($student)->where('event', 'updated')->latest('id')->firstOrFail())
            ->causer_id->toBe($this->admin->id)
            ->getProperty('impersonated_by')->toBeNull();
    });

    it('never impersonates yourself, administrators, inactive or unverified accounts', function (Closure $target): void {
        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('impersonate')->table($target($this->admin)));
    })->with([
        'yourself' => [fn (User $admin): User => $admin],
        'another administrator' => [fn (): User => User::factory()->admin()->create()],
        'a suspended member' => [fn (): User => User::factory()->student()->suspended()->create()],
        'a pending member' => [fn (): User => User::factory()->teacher()->pending()->create()],
        'an unverified member' => [fn (): User => User::factory()->student()->unverified()->create()],
    ]);
});

describe('deletion', function (): void {
    it('soft deletes, restores and permanently deletes a member', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->callAction(DeleteAction::class);

        expect($student->refresh()->trashed())->toBeTrue();

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->callAction(RestoreAction::class);

        expect($student->refresh()->trashed())->toBeFalse();

        $student->delete();

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->callAction(ForceDeleteAction::class);

        $this->assertModelMissing($student);
    });

    it('never offers to delete your own account', function (): void {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('delete')->table($this->admin));
    });

    it('skips your own account in a bulk deletion', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$student->id, $this->admin->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        expect($student->refresh()->trashed())->toBeTrue()
            ->and($this->admin->refresh()->trashed())->toBeFalse();
    });

    it('erases the member data when an account is permanently deleted', function (string $via): void {
        $student = createUser(Role::Student);
        $student->createToken('mobile');
        $student->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => []]);
        DB::table('sessions')->insert(['id' => 'member-session', 'user_id' => $student->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        $student->delete(); // logs a "deleted" entry whose old values hold the name and the e-mail

        if ($via === 'page') {
            Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
                ->callAction(ForceDeleteAction::class);
        } else {
            Livewire::test(ListUsers::class)
                ->filterTable('trashed', false)
                ->selectTableRecords([$student->id])
                ->callAction(TestAction::make(ForceDeleteBulkAction::class)->table()->bulk());
        }

        $this->assertModelMissing($student);
        $this->assertDatabaseMissing('activity_log', ['subject_type' => $student->getMorphClass(), 'subject_id' => $student->id]);
        $this->assertDatabaseMissing('notifications', ['notifiable_id' => $student->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $student->id]);
        $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $student->id]);

        expect(Activity::query()->where('attribute_changes', 'like', '%'.$student->email.'%')->exists())->toBeFalse();
    })->with(['page', 'bulk']);

    it('permanently deletes only the deleted accounts of a bulk selection', function (): void {
        $active = createUser(Role::Student);
        $deleted = createUser(Role::Student);
        $deleted->delete();

        Livewire::test(ListUsers::class)
            ->filterTable('trashed', true)
            ->selectTableRecords([$active->id, $deleted->id])
            ->callAction(TestAction::make(ForceDeleteBulkAction::class)->table()->bulk());

        $this->assertNotSoftDeleted($active);
        $this->assertModelMissing($deleted);
        $this->assertDatabaseHas('activity_log', ['subject_type' => $active->getMorphClass(), 'subject_id' => $active->id]);
    });
});

describe('form', function (): void {
    it('creates a member with a role, a profile and causes, and sends a password link', function (): void {
        Notification::fake();
        $department = Department::factory()->create();
        $causes = Cause::factory()->count(2)->create();

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name_ar' => 'سارة بوعامر',
                'name' => 'Sara Bouamer',
                'email' => 'sara.bouamer@univ-ghardaia.dz',
                'locale' => 'fr',
                'status' => AccountStatus::Active->value,
                'primary_role' => Role::Teacher->value,
                'is_media_cell' => true,
                'email_verified' => true,
                'profile.member_type' => MemberType::Teacher->value,
                'profile.employee_id' => 'ENS-12345',
                'profile.faculty_id' => $department->faculty_id,
                'profile.department_id' => $department->id,
                'profile.phone' => '0661234567',
                'causes' => $causes->modelKeys(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $member = User::query()->where('email', 'sara.bouamer@univ-ghardaia.dz')->with(['roles', 'profile', 'causes'])->sole();

        expect($member->primaryRole())->toBe(Role::Teacher)
            ->and($member->isMediaCell())->toBeTrue()
            ->and($member->hasVerifiedEmail())->toBeTrue()
            ->and($member->status)->toBe(AccountStatus::Active)
            ->and($member->approved_by)->toBe($this->admin->id)
            ->and($member->profile?->department_id)->toBe($department->id)
            ->and($member->profile?->employee_id)->toBe('ENS-12345')
            ->and($member->causes->modelKeys())->toEqualCanonicalizing($causes->modelKeys());

        Notification::assertSentTo($member, QueuedResetPassword::class);
    });

    it('validates that the department belongs to the selected faculty', function (): void {
        $department = Department::factory()->create();
        $otherDepartment = Department::factory()->create();
        $student = createUser(Role::Student);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm([
                'profile.faculty_id' => $department->faculty_id,
                'profile.department_id' => $otherDepartment->id,
            ])
            ->call('save')
            ->assertHasFormErrors(['profile.department_id']);
    });

    it('requires a level and a student id for students', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm([
                'profile.level' => null,
                'profile.student_id' => null,
            ])
            ->call('save')
            ->assertHasFormErrors(['profile.level' => 'required', 'profile.student_id' => 'required']);
    });

    it('applies the name, e-mail and student number rules of registration and the profile page', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm(['name_ar' => 'Karima Tiqrarine', 'name' => 'كريمة تيقرارين'])
            ->call('save')
            ->assertHasFormErrors(['name_ar' => 'regex', 'name' => 'regex']);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm(['email' => ' Amina.B@Univ-Ghardaia.dz ', 'profile.student_id' => ' ab-12 '])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($student->refresh()->email)->toBe('amina.b@univ-ghardaia.dz')
            ->and($student->profile()->sole()->student_id)->toBe('AB-12');

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm(['profile.student_id' => 'A'])
            ->call('save')
            ->assertHasFormErrors(['profile.student_id' => 'regex']);
    });

    it('empties the student details when the member becomes staff', function (): void {
        $student = createUser(Role::Student, [], ['level' => AcademicLevel::L2, 'student_id' => '202447000123']);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm(['profile.member_type' => MemberType::Staff->value])
            ->fillForm(['profile.employee_id' => 'ATS-00042'])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($student->profile()->sole())
            ->member_type->toBe(MemberType::Staff)
            ->level->toBeNull()
            ->student_id->toBeNull()
            ->employee_id->toBe('ATS-00042');
    });

    it('changes roles and e-mail verification, and audits the change', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->assertSchemaStateSet([
                'primary_role' => Role::Student->value,
                'is_media_cell' => false,
                'email_verified' => true,
            ])
            ->fillForm([
                'primary_role' => Role::Teacher->value,
                'is_media_cell' => true,
                'email_verified' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $student->refresh()->load('roles');

        expect($student->getRoleNames()->sort()->values()->all())->toBe(['media_cell', 'teacher'])
            ->and($student->hasVerifiedEmail())->toBeFalse();

        $activity = Activity::query()->where('event', 'access_updated')->sole();

        expect($activity->attribute_changes?->get('attributes'))->toBe(['roles' => ['media_cell', 'teacher'], 'email_verified' => false])
            ->and($activity->attribute_changes?->get('old'))->toBe(['roles' => ['student'], 'email_verified' => true]);
    });

    it('keeps the status read-only when editing', function (): void {
        $student = createUser(Role::Student);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->assertFormFieldDisabled('status');
    });

    it('does not let administrators change their own role or verification', function (): void {
        Livewire::test(EditUser::class, ['record' => $this->admin->getRouteKey()])
            ->assertFormFieldDisabled('primary_role')
            ->assertFormFieldDisabled('email_verified');
    });

    it('lets members with delegated user management change roles, except to administrator', function (): void {
        $delegate = mediaCellMemberWithUserPermissions(['ViewAny:User', 'View:User', 'Update:User']);
        $student = createUser(Role::Student);
        $this->actingAs($delegate);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm(['primary_role' => Role::Admin->value])
            ->call('save')
            ->assertHasFormErrors(['primary_role']);

        expect($student->fresh()?->getRoleNames()->all())->toBe(['student']);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm(['primary_role' => Role::Teacher->value])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($student->fresh()?->getRoleNames()->all())->toBe(['teacher']);
    });

    it('does not let members with delegated user management demote an administrator', function (): void {
        $delegate = mediaCellMemberWithUserPermissions(['ViewAny:User', 'View:User', 'Update:User']);
        $administrator = User::factory()->admin()->create(['name' => 'Karim Hadj']);
        $this->actingAs($delegate);

        // Phase 2: national administrators have no institution, so they are not even visible to the delegate.
        Livewire::test(EditUser::class, ['record' => $administrator->getRouteKey()])
            ->assertNotFound();

        expect($administrator->fresh())
            ->name->toBe('Karim Hadj')
            ->isAdmin()->toBeTrue();
    });

    it('does not let members with delegated user management create an administrator', function (): void {
        $delegate = mediaCellMemberWithUserPermissions(['ViewAny:User', 'View:User', 'Create:User']);
        $this->actingAs($delegate);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name_ar' => 'نادية قاسي',
                'name' => 'Nadia Kaci',
                'email' => 'nadia.kaci@univ-ghardaia.dz',
                'primary_role' => Role::Admin->value,
                'profile.member_type' => MemberType::Staff->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['primary_role']);

        expect(User::query()->where('email', 'nadia.kaci@univ-ghardaia.dz')->exists())->toBeFalse();
    });

    it('refuses an admin role change requested by a non-administrator', function (): void {
        $delegate = mediaCellMemberWithUserPermissions(['ViewAny:User', 'View:User', 'Update:User']);
        $student = createUser(Role::Student);
        $administrator = User::factory()->admin()->create();
        $access = app(AccountAccess::class);

        expect(fn () => $access->apply($student, Role::Admin, false, true, $delegate))->toThrow(HttpException::class);
        expect(fn () => $access->apply($administrator, Role::Student, false, true, $delegate))->toThrow(HttpException::class);
        expect(fn () => $access->apply($student, Role::Admin, false, true))->toThrow(HttpException::class);

        expect($student->fresh()?->getRoleNames()->all())->toBe(['student'])
            ->and($administrator->fresh()?->getRoleNames()->all())->toBe(['admin']);

        $access->apply($student, Role::Admin, false, true, $this->admin);

        expect($student->fresh()?->isAdmin())->toBeTrue();
    });

    it('saves nothing when the access change is refused', function (): void {
        $student = createUser(Role::Student, ['name' => 'Amina Saidi']);
        $this->mock(AccountAccess::class)->shouldReceive('apply')->andThrow(new HttpException(403));

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->fillForm(['name' => 'Amina Saidi Benali'])
            ->call('save')
            ->assertForbidden();

        expect($student->fresh()?->name)->toBe('Amina Saidi');
    });

    it('creates no account when the access settings are refused', function (): void {
        Notification::fake();
        $this->mock(AccountAccess::class)->shouldReceive('apply')->andThrow(new HttpException(403));

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name_ar' => 'نادية قاسي',
                'name' => 'Nadia Kaci',
                'email' => 'nadia.kaci@univ-ghardaia.dz',
                'primary_role' => Role::Teacher->value,
                'profile.member_type' => MemberType::Teacher->value,
            ])
            ->call('create')
            ->assertForbidden();

        expect(User::query()->where('email', 'nadia.kaci@univ-ghardaia.dz')->exists())->toBeFalse();
        Notification::assertNothingSent();
    });
});

describe('member page', function (): void {
    it('shows the profile and the activity of the member', function (): void {
        $teacher = createUser(Role::Teacher, ['name_ar' => 'نادية قاسمي']);
        $teacher->update(['name_ar' => 'نادية قاسمي بن عمر']);

        Livewire::test(ViewUser::class, ['record' => $teacher->getRouteKey()])
            ->assertOk()
            ->assertSee('نادية قاسمي بن عمر')
            ->assertSeeLivewire(ActivitiesRelationManager::class);

        Livewire::test(ActivitiesRelationManager::class, ['ownerRecord' => $teacher, 'pageClass' => ViewUser::class])
            ->assertOk()
            ->assertCanSeeTableRecords(Activity::query()->where('subject_id', $teacher->id)->where('subject_type', $teacher->getMorphClass())->get());
    });

    it('sends a password reset link', function (): void {
        Notification::fake();
        $teacher = createUser(Role::Teacher);

        Livewire::test(ViewUser::class, ['record' => $teacher->getRouteKey()])
            ->callAction('sendPasswordResetLink')
            ->assertNotified(__('admin.users.actions.send_reset_link.success'));

        Notification::assertSentTo($teacher, QueuedResetPassword::class);
    });

    it('writes dates the way the panel language does', function (Locale $locale, string $date, string $dateTime): void {
        App::setLocale($locale->value);
        Carbon::setLocale($locale->carbonLocale());
        $student = createUser(Role::Student, ['created_at' => '2026-11-16 14:30:00']);

        Livewire::test(ListUsers::class)
            ->assertTableColumnFormattedStateSet('created_at', $date, record: $student);

        Livewire::test(ViewUser::class, ['record' => $student->getRouteKey()])
            ->assertSee($dateTime);
    })->with([
        'Arabic' => [Locale::Ar, '16 نوفمبر 2026', '16 نوفمبر 2026 14:30'],
        'French' => [Locale::Fr, '16 novembre 2026', '16 novembre 2026 14:30'],
    ]);
});

describe('export', function (): void {
    it('exports the filtered members in the language of the administrator', function (): void {
        $fake = ExportAction::fake();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('export'))
            ->assertHasNoErrors();

        $fake->assertDispatched(UserExporter::class, fn (Export $export, $query, array $columnMap, array $options): bool => ($options['locale'] ?? null) === 'ar'
            && array_key_exists('name_ar', $columnMap)
            && ! array_key_exists('profile.phone', $columnMap));
    });

    it('exports a selection of members', function (): void {
        $fake = ExportBulkAction::fake();
        $selected = createUser(Role::Teacher);
        createUser(Role::Student);

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$selected->id])
            ->callAction(TestAction::make('export')->table()->bulk())
            ->assertHasNoErrors();

        $fake->assertDispatched(UserExporter::class, fn (Export $export, $query, array $columnMap, array $options, array $formats, ?array $records): bool => $records !== null
            && array_map(intval(...), $records) === [$selected->id]);
    });

    it('renders export rows with translated labels', function (): void {
        $teacher = createUser(Role::Teacher, ['name_ar' => 'كمال بلعيد']);

        $row = UserExporter::test(['name_ar' => 'Nom', 'primary_role' => 'Rôle', 'status' => 'Statut', 'profile.member_type' => 'Type', 'email_verified' => 'Vérifié'], ['locale' => 'fr'])
            ->export($teacher->load(['roles', 'profile.faculty', 'profile.department']));

        expect($row)->toBe(['كمال بلعيد', 'Enseignant', 'Actif', 'Enseignant', 'Oui']);
    });
});

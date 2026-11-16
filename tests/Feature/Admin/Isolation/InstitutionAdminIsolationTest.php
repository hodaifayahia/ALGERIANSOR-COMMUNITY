<?php

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Pages\Dashboard;
use App\Filament\Admin\Resources\Activities\Pages\ListActivities;
use App\Filament\Admin\Resources\Causes\Pages\EditCause;
use App\Filament\Admin\Resources\Causes\Pages\ListCauses;
use App\Filament\Admin\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Admin\Resources\Departments\Pages\EditDepartment;
use App\Filament\Admin\Resources\Departments\Pages\ListDepartments;
use App\Filament\Admin\Resources\Faculties\Pages\EditFaculty;
use App\Filament\Admin\Resources\Faculties\Pages\ListFaculties;
use App\Filament\Admin\Resources\Faculties\Pages\ViewFaculty;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\Pages\ViewUser;
use App\Filament\Admin\Resources\Users\Support\AccountAccess;
use App\Filament\Admin\Resources\Users\Support\AccountStatusWorkflow;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Admin\Widgets\PendingApprovals;
use App\Filament\Admin\Widgets\Support\MemberStatistics;
use App\Models\Activity;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Admin\Isolation\Support\TwoInstitutions;

/*
 * Isolation suite (contract §9.3): an institution administrator of A never reads, selects, changes or impersonates a
 * record of institution B or a national administrator, and cannot hand out the administrator roles.
 */

beforeEach(function (): void {
    $this->world = TwoInstitutions::create();
    $this->actingAs($this->world->admin['a']);
});

describe('lists', function (): void {
    it('lists the members of A only, never those of B nor national administrators or partners', function (): void {
        $world = $this->world;

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertCanSeeTableRecords($world->membersOf('a'))
            ->assertCanNotSeeTableRecords([...$world->membersOf('b'), $world->national, $world->partner])
            ->filterTable('trashed', false)
            ->assertCanSeeTableRecords([$world->deleted['a']])
            ->assertCanNotSeeTableRecords([$world->deleted['b']]);
    });

    it('hides the institution column and filter, which only make sense across institutions', function (): void {
        Livewire::test(ListUsers::class)
            ->assertTableColumnHidden('institution.name')
            ->assertTableFilterHidden('institution');
    });

    it('lists the faculties and departments of A only', function (): void {
        Livewire::test(ListFaculties::class)
            ->assertCanSeeTableRecords([$this->world->faculty['a']])
            ->assertCanNotSeeTableRecords([$this->world->faculty['b']]);

        Livewire::test(ListDepartments::class)
            ->assertCanSeeTableRecords([$this->world->department['a']])
            ->assertCanNotSeeTableRecords([$this->world->department['b']]);
    });

    it('lists the shared causes and the local causes of A, never those of B', function (): void {
        Livewire::test(ListCauses::class)
            ->assertCanSeeTableRecords([$this->world->cause['a'], $this->world->sharedCause])
            ->assertCanNotSeeTableRecords([$this->world->cause['b']])
            ->assertTableColumnStateSet('scope', __('admin.causes.fields.shared'), record: $this->world->sharedCause);
    });

    it('lists the activity entries of A only, never those of B nor the platform-level entries', function (): void {
        $ofA = Activity::withoutGlobalScopes()->where('institution_id', $this->world->a->id)->get();
        $ofB = Activity::withoutGlobalScopes()->where('institution_id', $this->world->b->id)->get();
        $platform = Activity::withoutGlobalScopes()->whereNull('institution_id')->get();

        expect($ofA)->not->toBeEmpty()
            ->and($ofB)->not->toBeEmpty()
            ->and($platform)->not->toBeEmpty();

        Livewire::test(ListActivities::class)
            ->assertCountTableRecords($ofA->count())
            ->assertCanSeeTableRecords([$ofA->sortByDesc('id')->firstOrFail()])
            ->assertCanNotSeeTableRecords($ofB)
            ->assertCanNotSeeTableRecords($platform);
    });

    it('finds no member of B in the global search', function (): void {
        $names = [$this->world->student['b']->name, $this->world->national->name];

        foreach ($names as $name) {
            expect(UserResource::getGlobalSearchResults($name)->all())->toBeEmpty();
        }

        expect(UserResource::getGlobalSearchResults($this->world->student['a']->name))->not->toBeEmpty();
    });

    it('counts only the members of A in the dashboard widgets and the navigation badge', function (): void {
        $totals = (new MemberStatistics)->totals();

        // A: two institution administrators, a student, a teacher (active), a pending teacher; the deleted student is not counted.
        expect($totals['registered'])->toBe(5)
            ->and($totals['members'])->toBe(4)
            ->and($totals['pending'])->toBe(1)
            ->and(UserResource::getNavigationBadge())->toBe('1');

        Livewire::test(PendingApprovals::class)
            ->assertCanSeeTableRecords([$this->world->pending['a']])
            ->assertCanNotSeeTableRecords([$this->world->pending['b']]);

        $this->get(Dashboard::getUrl())->assertOk();
    });
});

describe('record pages', function (): void {
    it('answers 404 for the pages of B’s records and of national administrators', function (Closure $page): void {
        [$component, $record] = $page($this->world);

        Livewire::test($component, ['record' => $record->getRouteKey()])->assertNotFound();
    })->with([
        'member of B (view)' => [fn (TwoInstitutions $world): array => [ViewUser::class, $world->student['b']]],
        'member of B (edit)' => [fn (TwoInstitutions $world): array => [EditUser::class, $world->teacher['b']]],
        'deleted member of B' => [fn (TwoInstitutions $world): array => [EditUser::class, $world->deleted['b']]],
        'national administrator' => [fn (TwoInstitutions $world): array => [EditUser::class, $world->national]],
        'partner' => [fn (TwoInstitutions $world): array => [ViewUser::class, $world->partner]],
        'faculty of B (view)' => [fn (TwoInstitutions $world): array => [ViewFaculty::class, $world->faculty['b']]],
        'faculty of B (edit)' => [fn (TwoInstitutions $world): array => [EditFaculty::class, $world->faculty['b']]],
        'department of B' => [fn (TwoInstitutions $world): array => [EditDepartment::class, $world->department['b']]],
        'local cause of B' => [fn (TwoInstitutions $world): array => [EditCause::class, $world->cause['b']]],
    ]);

    it('answers 404 over HTTP as well', function (): void {
        $this->get(UserResource::getUrl('view', ['record' => $this->world->student['b']]))->assertNotFound();
        $this->get(UserResource::getUrl('edit', ['record' => $this->world->national]))->assertNotFound();
        $this->get(UserResource::getUrl('view', ['record' => $this->world->student['a']]))->assertOk();
    });

    it('refuses to edit a shared cause or another administrator of A', function (): void {
        Livewire::test(EditCause::class, ['record' => $this->world->sharedCause->getRouteKey()])->assertForbidden();
        Livewire::test(EditUser::class, ['record' => $this->world->otherAdmin['a']->getRouteKey()])->assertForbidden();
    });
});

describe('relation selects', function (): void {
    it('offers and accepts only the faculties and departments of A for a member', function (): void {
        $world = $this->world;

        Livewire::test(EditUser::class, ['record' => $world->student['a']->getRouteKey()])
            ->fillForm(['profile.faculty_id' => $world->faculty['b']->id])
            ->call('save')
            ->assertHasFormErrors(['profile.faculty_id']);

        Livewire::test(EditUser::class, ['record' => $world->student['a']->getRouteKey()])
            ->fillForm(['profile.faculty_id' => $world->faculty['a']->id, 'profile.department_id' => $world->department['b']->id])
            ->call('save')
            ->assertHasFormErrors(['profile.department_id']);

        expect($world->student['a']->profile()->sole()->faculty_id)->toBe($world->faculty['a']->id);
    });

    it('offers and accepts only the local causes of A and the shared causes', function (): void {
        $world = $this->world;

        Livewire::test(EditUser::class, ['record' => $world->student['a']->getRouteKey()])
            ->fillForm(['causes' => [$world->cause['b']->id]])
            ->call('save')
            ->assertHasFormErrors(['causes.0']);

        expect($world->student['a']->causes()->pluck('causes.id')->all())->not->toContain($world->cause['b']->id);

        Livewire::test(EditUser::class, ['record' => $world->student['a']->getRouteKey()])
            ->fillForm(['causes' => [$world->cause['a']->id, $world->sharedCause->id]])
            ->call('save')
            ->assertHasNoFormErrors();

        expect($world->student['a']->causes()->pluck('causes.id')->all())->toEqualCanonicalizing([$world->cause['a']->id, $world->sharedCause->id]);
    });

    it('offers and accepts only the faculties of A for a department', function (): void {
        $departments = Department::withoutInstitutionScope()->count();

        Livewire::test(CreateDepartment::class)
            ->fillForm([
                'faculty_id' => $this->world->faculty['b']->id,
                'name' => ['ar' => 'قسم الفيزياء', 'fr' => null, 'en' => null],
            ])
            ->call('create')
            ->assertHasFormErrors(['faculty_id']);

        expect(Department::withoutInstitutionScope()->count())->toBe($departments);
    });

    it('creates members in A whatever institution the form state names', function (): void {
        Notification::fake();

        Livewire::test(CreateUser::class)
            ->assertFormFieldHidden('institution_id')
            ->fillForm([
                'name_ar' => 'نادية قاسي',
                'name' => 'Nadia Kaci',
                'email' => 'nadia.kaci@univ-ghardaia.dz',
                'primary_role' => Role::Student->value,
                'institution_id' => $this->world->b->id,
                'profile.member_type' => MemberType::Student->value,
                'profile.level' => AcademicLevel::L1->value,
                'profile.student_id' => 'S-2026-777',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $member = User::withoutInstitutionScope()->where('email', 'nadia.kaci@univ-ghardaia.dz')->sole();

        expect($member->institution_id)->toBe($this->world->a->id)
            ->and($member->profile()->sole()->institution_id)->toBe($this->world->a->id);
    });
});

describe('bulk actions', function (): void {
    it('cannot delete, restore or approve the records of B', function (): void {
        $world = $this->world;
        Notification::fake();

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$world->student['b']->id, $world->student['a']->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        Livewire::test(ListUsers::class)
            ->filterTable('trashed', false)
            ->selectTableRecords([$world->deleted['b']->id])
            ->callAction(TestAction::make(RestoreBulkAction::class)->table()->bulk());

        Livewire::test(ListUsers::class)
            ->selectTableRecords([$world->pending['b']->id, $world->pending['a']->id])
            ->callAction(TestAction::make('approveSelected')->table()->bulk());

        Livewire::test(ListFaculties::class)
            ->selectTableRecords([$world->faculty['b']->id])
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

        expect($world->student['b']->fresh()?->trashed())->toBeFalse()
            ->and($world->student['a']->fresh()?->trashed())->toBeTrue()
            ->and(User::withoutInstitutionScope()->withTrashed()->find($world->deleted['b']->id)?->trashed())->toBeTrue()
            ->and(User::withoutInstitutionScope()->find($world->pending['b']->id)?->status)->toBe(AccountStatus::Pending)
            ->and(User::withoutInstitutionScope()->find($world->pending['a']->id)?->status)->toBe(AccountStatus::Active)
            ->and(Faculty::withoutInstitutionScope()->whereKey($world->faculty['b']->id)->exists())->toBeTrue();
    });

    it('cannot restore a deleted national administrator through the bulk restore', function (): void {
        $national = User::factory()->admin()->create();
        $national->delete();

        expect($this->world->admin['a']->can('restore', $national))->toBeFalse();

        Livewire::test(ListUsers::class)
            ->filterTable('trashed', false)
            ->assertCanNotSeeTableRecords([$national])
            ->selectTableRecords([$national->id])
            ->callAction(TestAction::make(RestoreBulkAction::class)->table()->bulk());

        expect(User::withoutInstitutionScope()->withTrashed()->find($national->id)?->trashed())->toBeTrue();
    });
});

describe('account management', function (): void {
    it('cannot impersonate, suspend or edit another administrator of A', function (): void {
        $otherAdmin = $this->world->otherAdmin['a'];
        $actor = $this->world->admin['a'];

        expect($actor->can('impersonate', $otherAdmin))->toBeFalse()
            ->and($actor->can('update', $otherAdmin))->toBeFalse()
            ->and($actor->can('delete', $otherAdmin))->toBeFalse()
            ->and(AccountStatusWorkflow::canSuspend($actor, $otherAdmin))->toBeFalse()
            ->and($actor->can('impersonate', $this->world->student['a']))->toBeTrue();

        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('impersonate')->table($otherAdmin))
            ->assertActionVisible(TestAction::make('impersonate')->table($this->world->student['a']));

        expect(fn () => app(AccountStatusWorkflow::class)->suspend($otherAdmin, $actor, 'Test'))->toThrow(HttpException::class);
    });

    it('cannot decide on accounts of B, even when called directly', function (): void {
        Notification::fake();

        expect(fn () => app(AccountStatusWorkflow::class)->approve($this->world->pending['b'], $this->world->admin['a']))
            ->toThrow(HttpException::class);

        expect(User::withoutInstitutionScope()->find($this->world->pending['b']->id)?->status)->toBe(AccountStatus::Pending);
    });

    it('refuses the administrator roles and the media cell server-side', function (Role $role): void {
        $student = $this->world->student['a'];
        $access = app(AccountAccess::class);

        expect(fn () => $access->apply($student, $role, false, true, $this->world->admin['a']))->toThrow(HttpException::class);
        expect(fn () => $access->apply($this->world->otherAdmin['a'], Role::Teacher, false, true, $this->world->admin['a']))->toThrow(HttpException::class);

        $access->apply($student, Role::Student, true, true, $this->world->admin['a']);

        expect($student->fresh()?->getRoleNames()->all())->toBe(['student']);
    })->with([
        'admin' => [Role::Admin],
        'institution_admin' => [Role::InstitutionAdmin],
        'partner' => [Role::Partner],
    ]);

    it('offers only the teacher and student roles and ignores a forged media-cell or institution state', function (): void {
        $student = $this->world->student['a'];

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->assertFormFieldHidden('is_media_cell')
            ->assertFormFieldHidden('institution_id')
            ->fillForm(['primary_role' => Role::InstitutionAdmin->value])
            ->call('save')
            ->assertHasFormErrors(['primary_role']);

        Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
            ->set('data.is_media_cell', true)
            ->set('data.institution_id', $this->world->b->id)
            ->fillForm(['primary_role' => Role::Teacher->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $student->refresh();

        expect($student->getRoleNames()->all())->toBe(['teacher'])
            ->and($student->institution_id)->toBe($this->world->a->id);
    });
});

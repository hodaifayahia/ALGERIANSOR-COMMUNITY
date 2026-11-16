<?php

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Resources\Causes\Pages\CreateCause;
use App\Filament\Admin\Resources\Causes\Pages\ListCauses;
use App\Filament\Admin\Resources\Faculties\Pages\CreateFaculty;
use App\Filament\Admin\Resources\Faculties\Pages\ListFaculties;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Widgets\Support\MemberStatistics;
use App\Models\Activity;
use App\Models\Cause;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Admin\Isolation\Support\TwoInstitutions;

/*
 * Isolation suite (contract §9.3), national side: the "all institutions" view lists A and B; viewing B lists only
 * B, creates scoped records in B and still moves members and creates institution-less national administrators.
 */

beforeEach(function (): void {
    $this->world = TwoInstitutions::create();
});

it('lists every institution in the "all institutions" view, with the institution column and filter', function (): void {
    $world = $this->world;
    $this->actingAs($world->national);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$world->student['a'], $world->student['b'], $world->partner])
        ->assertTableColumnVisible('institution.name')
        ->assertTableColumnStateSet('institution.name', $world->b->name, record: $world->student['b'])
        ->filterTable('institution', $world->b->id)
        ->assertCanSeeTableRecords([$world->student['b']])
        ->assertCanNotSeeTableRecords([$world->student['a'], $world->national]);

    Livewire::test(ListFaculties::class)
        ->assertCanSeeTableRecords([$world->faculty['a'], $world->faculty['b']]);

    expect((new MemberStatistics)->totals()['registered'])->toBe(User::withoutInstitutionScope()->count());
});

it('lists only the records of B while viewing B, and never the national administrators', function (): void {
    $world = $this->world;
    $world->viewAsNational($world->b);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords($world->membersOf('b'))
        ->assertCanNotSeeTableRecords([...$world->membersOf('a'), $world->national, $world->partner])
        ->assertTableColumnHidden('institution.name');

    Livewire::test(ListCauses::class)
        ->assertCanSeeTableRecords([$world->cause['b'], $world->sharedCause])
        ->assertCanNotSeeTableRecords([$world->cause['a']]);

    expect((new MemberStatistics)->totals()['registered'])->toBe(5);
});

it('creates faculties and members in B while viewing B', function (): void {
    Notification::fake();
    $world = $this->world;
    $world->viewAsNational($world->b);

    Livewire::test(CreateFaculty::class)
        ->assertSchemaStateSet(['institution_id' => $world->b->id])
        ->fillForm([
            'code' => 'FSNV',
            'name' => ['ar' => 'كلية علوم الطبيعة والحياة', 'fr' => null, 'en' => null],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Faculty::withoutInstitutionScope()->where('code', 'FSNV')->sole()->institution_id)->toBe($world->b->id);

    Livewire::test(CreateUser::class)
        ->assertSchemaStateSet(['institution_id' => $world->b->id])
        ->fillForm([
            'name_ar' => 'سليم بن داود',
            'name' => 'Salim Bendaoud',
            'email' => 'salim.bendaoud@example.com',
            'primary_role' => Role::Student->value,
            'profile.member_type' => MemberType::Student->value,
            'profile.level' => AcademicLevel::L2->value,
            'profile.student_id' => 'S-2026-002',
            'profile.faculty_id' => $world->faculty['b']->id,
            'profile.department_id' => $world->department['b']->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $member = User::withoutInstitutionScope()->where('email', 'salim.bendaoud@example.com')->sole();

    expect($member->institution_id)->toBe($world->b->id)
        ->and(UserProfile::withoutInstitutionScope()->where('user_id', $member->id)->sole())
        ->institution_id->toBe($world->b->id)
        ->faculty_id->toBe($world->faculty['b']->id);
});

it('creates a national administrator without institution while viewing B', function (): void {
    Notification::fake();
    $world = $this->world;
    $world->viewAsNational($world->b);

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name_ar' => 'ليلى بن عيسى',
            'name' => 'Leila Benaissa',
            'email' => 'leila.benaissa@example.com',
            'primary_role' => Role::Admin->value,
        ])
        ->assertFormFieldHidden('institution_id')
        ->fillForm(['profile.member_type' => MemberType::Staff->value])
        ->call('create')
        ->assertHasNoFormErrors();

    $admin = User::withoutInstitutionScope()->where('email', 'leila.benaissa@example.com')->sole();

    expect($admin->institution_id)->toBeNull()
        ->and($admin->isAdmin())->toBeTrue()
        ->and(UserProfile::withoutInstitutionScope()->where('user_id', $admin->id)->sole()->institution_id)->toBeNull();
});

it('creates a shared cause while viewing B when the institution is left empty', function (): void {
    $world = $this->world;
    $world->viewAsNational($world->b);

    Livewire::test(CreateCause::class)
        ->assertSchemaStateSet(['institution_id' => $world->b->id])
        ->fillForm([
            'institution_id' => null,
            'name' => ['ar' => 'حماية الواحات', 'fr' => null, 'en' => 'Oasis protection'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Cause::withoutInstitutionScope()->where('slug', 'oasis-protection')->sole()->institution_id)->toBeNull();
});

it('moves a member of B to A, with the faculty and department chosen in A', function (): void {
    $world = $this->world;
    $student = $world->student['b'];
    $world->viewAsNational($world->b);

    Livewire::test(EditUser::class, ['record' => $student->getRouteKey()])
        ->assertSchemaStateSet(['institution_id' => $world->b->id])
        ->fillForm(['institution_id' => $world->a->id])
        ->assertSchemaStateSet(['profile.faculty_id' => null])
        ->fillForm([
            'profile.faculty_id' => $world->faculty['a']->id,
            'profile.department_id' => $world->department['a']->id,
            'profile.student_id' => 'S-2026-009',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $moved = User::withoutInstitutionScope()->findOrFail($student->id);
    $profile = UserProfile::withoutInstitutionScope()->where('user_id', $student->id)->sole();

    expect($moved->institution_id)->toBe($world->a->id)
        ->and($profile->institution_id)->toBe($world->a->id)
        ->and($profile->faculty_id)->toBe($world->faculty['a']->id)
        ->and($profile->department_id)->toBe($world->department['a']->id)
        ->and(Activity::withoutGlobalScopes()->where('event', User::INSTITUTION_CHANGED_EVENT)->where('subject_id', $student->id)->exists())->toBeTrue();
});

it('validates the faculty, department and student number against the institution chosen for the member', function (): void {
    $world = $this->world;
    $this->actingAs($world->national);

    Livewire::test(EditUser::class, ['record' => $world->student['b']->getRouteKey()])
        ->fillForm(['institution_id' => $world->a->id])
        ->fillForm(['profile.faculty_id' => $world->faculty['b']->id])
        ->call('save')
        ->assertHasFormErrors(['profile.faculty_id']);

    // The same student number already exists in A.
    Livewire::test(EditUser::class, ['record' => $world->student['b']->getRouteKey()])
        ->fillForm(['institution_id' => $world->a->id])
        ->fillForm(['profile.faculty_id' => $world->faculty['a']->id, 'profile.student_id' => 'S-2026-001'])
        ->call('save')
        ->assertHasFormErrors(['profile.student_id' => 'unique']);

    expect(User::withoutInstitutionScope()->findOrFail($world->student['b']->id)->institution_id)->toBe($world->b->id);
});

<?php

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Pages\CreateUser;
use App\Filament\Admin\Resources\Users\Pages\EditUser;
use App\Filament\Admin\Resources\Users\Schemas\UserForm;
use App\Filament\Admin\Resources\Users\Support\AccountAccess;
use App\Models\Department;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Institution rules of the member form (contract §7.2, §5.3): role options, the national-only institution select and
 * media-cell toggle, per-institution student and employee numbers, partner and alumni records.
 */

beforeEach(function (): void {
    Notification::fake();
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function newStudentFormData(array $overrides = []): array
{
    return [
        'name_ar' => 'أمينة بلقاسم',
        'name' => 'Amina Belkacem',
        'email' => 'amina.belkacem@univ-ghardaia.dz',
        'primary_role' => Role::Student->value,
        'profile.member_type' => MemberType::Student->value,
        'profile.level' => AcademicLevel::L3->value,
        'profile.student_id' => '202447000555',
        ...$overrides,
    ];
}

it('offers every primary role but partner to national administrators, and teacher and student to others', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    expect(array_keys(UserForm::primaryRoleOptions()))->toBe(['admin', 'institution_admin', 'teacher', 'student']);

    $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());
    expect(array_keys(UserForm::primaryRoleOptions()))->toBe(['teacher', 'student'])
        // The current role of a record stays listed (its field is then disabled).
        ->and(array_keys(UserForm::primaryRoleOptions(createUser(Role::InstitutionAdmin))))->toBe(['institution_admin', 'teacher', 'student']);

    expect(AccountAccess::assignableRoles(null))->toBe([Role::Teacher, Role::Student]);
});

it('shows the institution select and the media cell toggle to national administrators only', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(CreateUser::class)
        ->assertFormFieldVisible('institution_id')
        ->assertFormFieldVisible('is_media_cell')
        ->assertSchemaStateSet(['institution_id' => primaryInstitution()->id])
        ->fillForm(['primary_role' => Role::Admin->value])
        ->assertFormFieldHidden('institution_id');

    $this->actingAs(User::factory()->institutionAdmin()->withTwoFactor()->create());

    Livewire::test(CreateUser::class)
        ->assertFormFieldHidden('institution_id')
        ->assertFormFieldHidden('is_media_cell');
});

it('requires an institution unless the member becomes a national administrator', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(CreateUser::class)
        ->fillForm(newStudentFormData(['institution_id' => null]))
        ->call('create')
        ->assertHasFormErrors(['institution_id' => 'required']);
});

it('creates a member in the chosen institution, with its faculties only', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $other = createInstitution();
    $department = Department::factory()->forInstitution($other)->create();
    $primaryDepartment = Department::factory()->create();

    Livewire::test(CreateUser::class)
        ->fillForm(newStudentFormData(['institution_id' => $other->id]))
        ->fillForm(['profile.faculty_id' => $primaryDepartment->faculty_id])
        ->call('create')
        ->assertHasFormErrors(['profile.faculty_id']);

    Livewire::test(CreateUser::class)
        ->fillForm(newStudentFormData(['institution_id' => $other->id]))
        ->fillForm(['profile.faculty_id' => $department->faculty_id, 'profile.department_id' => $department->id])
        ->call('create')
        ->assertHasNoFormErrors();

    $member = User::query()->where('email', 'amina.belkacem@univ-ghardaia.dz')->sole();

    expect($member->institution_id)->toBe($other->id)
        ->and($member->profile()->sole()->department_id)->toBe($department->id);
});

it('keeps student and employee numbers unique per institution only', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $other = createInstitution();
    createUser(Role::Student, [], ['student_id' => '202447000555']);
    createUser(Role::Teacher, [], ['employee_id' => 'ENS-55555']);

    Livewire::test(CreateUser::class)
        ->fillForm(newStudentFormData())
        ->call('create')
        ->assertHasFormErrors(['profile.student_id' => 'unique']);

    Livewire::test(CreateUser::class)
        ->fillForm(newStudentFormData(['institution_id' => $other->id]))
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(CreateUser::class)
        ->fillForm(newStudentFormData([
            'email' => 'karim.teacher@univ-ghardaia.dz',
            'primary_role' => Role::Teacher->value,
            'profile.member_type' => MemberType::Teacher->value,
            'profile.employee_id' => 'ENS-55555',
        ]))
        ->call('create')
        ->assertHasFormErrors(['profile.employee_id' => 'unique']);

    expect(UserProfile::withoutInstitutionScope()->where('student_id', '202447000555')->count())->toBe(2);
});

it('removes the institution of a member who becomes a national administrator', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($admin);
    $teacher = createUser(Role::Teacher);

    Livewire::test(EditUser::class, ['record' => $teacher->getRouteKey()])
        ->fillForm(['primary_role' => Role::Admin->value])
        ->assertFormFieldHidden('institution_id')
        ->call('save')
        ->assertHasNoFormErrors();

    $teacher->refresh();

    expect($teacher->isAdmin())->toBeTrue()
        ->and($teacher->institution_id)->toBeNull()
        ->and(UserProfile::withoutInstitutionScope()->where('user_id', $teacher->id)->sole()->institution_id)->toBeNull();
});

it('gives the media cell only when a national administrator asks for it', function (): void {
    $student = createUser(Role::Student);
    $access = app(AccountAccess::class);

    $access->apply($student, Role::Student, true, true, User::factory()->institutionAdmin()->create());
    expect($student->fresh()?->isMediaCell())->toBeFalse();

    $access->apply($student, Role::Student, true, true, User::factory()->admin()->create());
    expect($student->fresh()?->isMediaCell())->toBeTrue();

    // An institution administrator saving the member keeps the media cell they cannot change.
    $access->apply($student, Role::Teacher, false, true, User::factory()->institutionAdmin()->create());
    expect($student->fresh()?->getRoleNames()->sort()->values()->all())->toBe(['media_cell', 'teacher']);
});

it('keeps the partner role and the null institution when a national administrator edits a partner', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $partner = createUser(Role::Partner, ['name' => 'Nadia Partner', 'name_ar' => 'نادية الشريكة']);

    Livewire::test(EditUser::class, ['record' => $partner->getRouteKey()])
        ->assertFormFieldHidden('primary_role')
        ->assertFormFieldHidden('institution_id')
        ->assertSchemaComponentVisible('partner_role')
        ->fillForm(['name' => 'Nadia Partenaire'])
        ->call('save')
        ->assertHasNoFormErrors();

    $partner->refresh();

    expect($partner->name)->toBe('Nadia Partenaire')
        ->and($partner->getRoleNames()->all())->toBe(['partner'])
        ->and($partner->institution_id)->toBeNull()
        ->and($partner->profile()->exists())->toBeFalse();
});

it('never gives or removes the partner role through the member form', function (): void {
    $admin = User::factory()->admin()->create();
    $access = app(AccountAccess::class);

    expect(fn () => $access->apply(createUser(Role::Student), Role::Partner, false, true, $admin))->toThrow(HttpException::class);
    expect(fn () => $access->apply(createUser(Role::Partner), Role::Student, false, true, $admin))->toThrow(HttpException::class);
});

it('shows the member type of an alumni record read-only and keeps the graduation history', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    $alumnus = User::factory()->alumni(2024)->create();
    $studentId = $alumnus->profile()->sole()->student_id;

    Livewire::test(EditUser::class, ['record' => $alumnus->getRouteKey()])
        ->assertFormFieldDisabled('profile.member_type')
        ->assertFormFieldDisabled('profile.student_id')
        ->fillForm(['profile.member_type' => MemberType::Student->value, 'profile.student_id' => 'X-1'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($alumnus->profile()->sole())
        ->member_type->toBe(MemberType::Alumni)
        ->student_id->toBe($studentId)
        ->graduation_year->toBe(2024);
});

it('offers only the registrable member types for other members', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(CreateUser::class)
        ->fillForm(newStudentFormData(['profile.member_type' => MemberType::Alumni->value]))
        ->call('create')
        ->assertHasFormErrors(['profile.member_type']);
});

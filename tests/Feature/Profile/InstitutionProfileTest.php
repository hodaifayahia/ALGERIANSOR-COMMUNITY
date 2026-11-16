<?php

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Filament\Shared\Pages\Onboarding;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * The profile page in a multi-institution platform (ADR-041, ADR-043, ADR-045): options, uniqueness and the e-mail
 * domain rule follow the member's own institution; alumni keep their student record as read-only history; members
 * without an institution (national administrators, partners) only edit their identity, language and password.
 */

beforeEach(function (): void {
    $this->institution = createInstitution(['email_domains' => ['oasis-test.example']]);
    $this->department = Department::factory()->forInstitution($this->institution)->create();
    $this->faculty = $this->department->faculty;
    $this->primaryDepartment = Department::factory()->create();
});

function memberOf(User $member, string $panel = 'student'): void
{
    Filament::setCurrentPanel($panel);
    test()->actingAs($member);
}

/**
 * The option keys a select or checkbox list of the page offers.
 *
 * @return list<int|string>
 */
function offeredOptions(Testable $component, string $field): array
{
    $component = collect($component->instance()->form->getFlatFields(withHidden: true))
        ->first(fn (mixed $candidate): bool => $candidate->getName() === $field);

    return array_map(intval(...), array_keys($component->getOptions()));
}

it('offers only the faculties and departments of the member institution', function (): void {
    $member = createUser(Role::Student, ['institution_id' => $this->institution->id]);
    memberOf($member);

    $component = Livewire::test(EditProfile::class);
    $options = offeredOptions($component, 'faculty_id');

    expect($options)->toContain($this->faculty->id)
        ->and($options)->not->toContain($this->primaryDepartment->faculty_id)
        ->and(Faculty::withoutInstitutionScope()->whereKey($options)->pluck('institution_id')->unique()->values()->all())
        ->toBe([$this->institution->id]);

    $component
        ->fillForm(['faculty_id' => $this->primaryDepartment->faculty_id, 'department_id' => $this->primaryDepartment->id])
        ->call('save')
        ->assertHasFormErrors(['faculty_id']);

    expect($member->profile?->refresh()->faculty_id)->not->toBe($this->primaryDepartment->faculty_id);
});

it('refuses a department of another institution, even under a faculty of its own', function (): void {
    $member = createUser(Role::Student, ['institution_id' => $this->institution->id]);
    memberOf($member);

    Livewire::test(EditProfile::class)
        ->fillForm(['faculty_id' => $this->faculty->id, 'department_id' => $this->primaryDepartment->id])
        ->call('save')
        ->assertHasFormErrors(['department_id']);

    expect($member->profile?->refresh()->department_id)->not->toBe($this->primaryDepartment->id);
});

it('saves a faculty and a department of the member institution', function (): void {
    $member = createUser(Role::Student, ['institution_id' => $this->institution->id]);
    memberOf($member);

    Livewire::test(EditProfile::class)
        ->fillForm(['faculty_id' => $this->faculty->id, 'department_id' => $this->department->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($member->profile?->refresh())
        ->faculty_id->toBe($this->faculty->id)
        ->department_id->toBe($this->department->id)
        ->institution_id->toBe($this->institution->id);
});

it('keeps student numbers unique inside the member institution only', function (): void {
    createUser(Role::Student, [], ['student_id' => '202147000123']);
    $member = createUser(Role::Student, ['institution_id' => $this->institution->id]);
    memberOf($member);

    Livewire::test(EditProfile::class)
        ->fillForm(['student_id' => '202147000123'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($member->profile?->refresh()->student_id)->toBe('202147000123');

    $classmate = createUser(Role::Student, ['institution_id' => $this->institution->id]);
    memberOf($classmate);

    Livewire::test(EditProfile::class)
        ->fillForm(['student_id' => '202147000123'])
        ->call('save')
        ->assertHasFormErrors(['student_id' => 'unique']);
});

it('keeps staff numbers unique inside the member institution only', function (): void {
    createUser(Role::Teacher, [], ['employee_id' => 'ENS-00412']);
    $member = createUser(Role::Teacher, ['institution_id' => $this->institution->id]);
    memberOf($member, 'teacher');

    Livewire::test(EditProfile::class)
        ->fillForm(['employee_id' => 'ENS-00412'])
        ->call('save')
        ->assertHasNoFormErrors();

    $colleague = createUser(Role::Teacher, ['institution_id' => $this->institution->id]);
    memberOf($colleague, 'teacher');

    Livewire::test(EditProfile::class)
        ->fillForm(['employee_id' => 'ENS-00412'])
        ->call('save')
        ->assertHasFormErrors(['employee_id' => 'unique']);
});

it('checks a new e-mail address against the member institution domains only', function (): void {
    $this->institution->update(['restrict_email_domains' => true]);
    $member = createUser(Role::Student, ['institution_id' => $this->institution->id]);
    $primaryMember = createUser(Role::Student);
    memberOf($member);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'amina@gmail.com', 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasFormErrors(['email']);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'amina@oasis-test.example', 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasNoFormErrors();

    // The primary institution does not restrict its domains: its members may use any address.
    memberOf($primaryMember);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'karima@gmail.com', 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('offers the shared causes and the local causes of the member institution only', function (): void {
    $shared = Cause::factory()->sdg(5)->create();
    $local = Cause::factory()->forInstitution($this->institution)->create();
    $foreign = Cause::factory()->forInstitution(primaryInstitution())->create();
    $member = createUser(Role::Student, ['institution_id' => $this->institution->id]);
    memberOf($member);

    $component = Livewire::test(EditProfile::class);
    $options = offeredOptions($component, 'causes');

    expect($options)->toContain($shared->id)
        ->and($options)->toContain($local->id)
        ->and($options)->not->toContain($foreign->id);

    $component
        ->fillForm(['causes' => [(string) $shared->id, (string) $local->id, (string) $foreign->id]])
        ->call('save');

    expect($member->causes()->withoutGlobalScopes()->pluck('causes.id')->all())->not->toContain($foreign->id);
});

it('offers the same causes in the onboarding wizard', function (): void {
    $local = Cause::factory()->forInstitution($this->institution)->create();
    $foreign = Cause::factory()->forInstitution(primaryInstitution())->create();
    $member = User::factory()->student()->forInstitution($this->institution)->notOnboarded()->create();
    memberOf($member);

    $options = offeredOptions(Livewire::test(Onboarding::class), 'causes');

    expect($options)->toContain($local->id)
        ->and($options)->not->toContain($foreign->id);
});

it('shows the student record of alumni read-only and keeps it on save', function (): void {
    $alumnus = User::factory()->alumni(2024)->create();
    $profile = $alumnus->profile()->firstOrFail();
    memberOf($alumnus);

    Livewire::test(EditProfile::class)
        ->assertSeeText(__('profile.fields.alumni_history.text', ['year' => '2024'], 'ar'))
        ->assertFormFieldDisabled('faculty_id')
        ->assertFormFieldDisabled('department_id')
        ->assertFormFieldDisabled('level')
        ->assertFormFieldDisabled('student_id')
        ->assertFormFieldHidden('employee_id')
        ->fillForm([
            'phone' => '0661234567',
            'faculty_id' => $this->primaryDepartment->faculty_id,
            'department_id' => $this->primaryDepartment->id,
            'level' => AcademicLevel::L1->value,
            'student_id' => '209900000001',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $saved = UserProfile::query()->whereKey($profile->id)->firstOrFail();

    expect($saved->member_type)->toBe(MemberType::Alumni)
        ->and($saved->phone)->toBe('0661234567')
        ->and($saved->level)->toBe(AcademicLevel::M2)
        ->and($saved->student_id)->toBe($profile->student_id)
        ->and($saved->faculty_id)->toBe($profile->faculty_id)
        ->and($saved->department_id)->toBe($profile->department_id)
        ->and($saved->graduation_year)->toBe(2024);
});

it('shows a partner only the identity, language and password sections and creates no profile', function (): void {
    $partner = createUser(Role::Partner);

    $this->actingAs($partner)
        ->get('/partner/profile')
        ->assertOk()
        ->assertSeeText(__('profile.sections.identity.heading', [], 'ar'))
        ->assertSeeText(__('profile.sections.preferences.heading', [], 'ar'))
        ->assertSeeText(__('profile.sections.password.heading', [], 'ar'))
        ->assertDontSeeText(__('profile.sections.academic.heading', [], 'ar'))
        ->assertDontSeeText(__('profile.sections.interests.heading', [], 'ar'));

    memberOf($partner, 'partner');

    Livewire::test(EditProfile::class)
        ->fillForm(['name' => 'Nadia Bensalem', 'name_ar' => 'نادية بن سالم'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($partner->refresh()->name)->toBe('Nadia Bensalem')
        ->and(UserProfile::withoutInstitutionScope()->where('user_id', $partner->id)->exists())->toBeFalse();
});

it('leaves the profile of a national administrator untouched', function (): void {
    $admin = User::factory()->admin(['phone' => '0661234567'])->withTwoFactor()->create();
    $profile = UserProfile::withoutInstitutionScope()->where('user_id', $admin->id)->firstOrFail();

    $this->actingAs($admin)
        ->get('/admin/profile')
        ->assertOk()
        ->assertDontSeeText(__('profile.sections.academic.heading', [], 'ar'))
        ->assertDontSeeText(__('profile.sections.interests.heading', [], 'ar'));

    memberOf($admin, 'admin');

    Livewire::test(EditProfile::class)
        ->fillForm(['name' => 'Souad Gacemi', 'phone' => '0770000000'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($admin->refresh()->name)->toBe('Souad Gacemi')
        ->and($profile->refresh()->phone)->toBe('0661234567');
});

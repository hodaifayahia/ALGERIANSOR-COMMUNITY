<?php

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Notifications\Auth\QueuedVerifyEmail;
use App\Settings\RegistrationSettings;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;

/*
 * Fortify registration (`/register`): the three-step wizard, account creation (role, status, profile, causes,
 * consent), administrator notification and the validation rules of App\Actions\Fortify\RegistrationRules.
 * These cases register in the primary institution, the only one open (the request may then leave the institution
 * out, like the form whose select is hidden); InstitutionRegistrationTest covers several institutions.
 */

/**
 * A valid student registration for the given department; override fields per test.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function studentRegistration(Department $department, array $overrides = []): array
{
    return array_merge([
        'name_ar' => 'أمينة بن عيسى',
        'name' => 'Amina Benaissa',
        'email' => 'Amina.Benaissa@univ-ghardaia.dz',
        'password' => 'Ghardaia2026Asr',
        'password_confirmation' => 'Ghardaia2026Asr',
        'member_type' => 'student',
        'faculty_id' => $department->faculty_id,
        'department_id' => $department->id,
        'level' => 'l2',
        'student_id' => '202447001234',
        'phone' => '+213 661 23 45 67',
        'causes' => [],
        'skills' => ['التصميم الجرافيكي', ' القيادة '],
        'privacy_consent' => true,
        'terms' => true,
    ], $overrides);
}

it('renders the registration wizard with its reference data', function (): void {
    $department = Department::factory()->create();
    Faculty::factory()->inactive()->create();
    $cause = Cause::factory()->sdg(4)->create(['color' => '#C5192D']);
    Cause::factory()->inactive()->create();

    $this->withHeader('Accept-Language', 'ar')
        ->get(route('register', ['type' => 'teacher']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('auth/Register')
            ->where('registration.open', true)
            ->where('registration.max_causes', 8)
            ->where('registration.max_skills', 10)
            ->has('institutions', 1)
            ->where('institutions.0', [
                'value' => primaryInstitution()->id,
                'label' => 'جامعة غرداية',
                'email_domains' => ['univ-ghardaia.dz', 'univ-ghardaia.edu.dz'],
                'restricted' => false,
                'teachers_require_approval' => true,
                'staff_require_approval' => false,
            ])
            ->has('faculties', 1)
            ->where('faculties.0.id', $department->faculty_id)
            ->where('faculties.0.institution', primaryInstitution()->id)
            ->where('faculties.0.departments.0.id', $department->id)
            ->where('faculties.0.departments.0.name', $department->getTranslation('name', 'ar'))
            ->has('causes', 1)
            ->where('causes.0.id', $cause->id)
            ->where('causes.0.institution', null)
            ->where('causes.0.color', '#C5192D')
            ->where('causes.0.sdg_number', 4)
            ->has('memberTypes', 3)
            ->where('memberTypes.0', ['value' => 'student', 'label' => MemberType::Student->getLabel()])
            ->has('levels', 6)
            ->where('levels.0.value', AcademicLevel::L1->value)
            ->where('initialMemberType', 'teacher')
            ->where('legal.privacy_url', route('privacy'))
            ->where('legal.terms_url', route('terms'))
            ->has('skillSuggestions'));
});

it('registers a student whose account works at once, without a confirmation e-mail', function (): void {
    Notification::fake();
    $admin = createUser(Role::Admin);
    $department = Department::factory()->create();
    $causes = Cause::factory()->count(2)->create();

    $this->withHeader('Accept-Language', 'ar')
        ->post(route('register.store'), studentRegistration($department, [
            'causes' => $causes->pluck('id')->all(),
        ]))
        ->assertRedirect(url('/student'));

    $student = User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->firstOrFail();
    $this->assertAuthenticatedAs($student);

    expect($student)
        ->name_ar->toBe('أمينة بن عيسى')
        ->name->toBe('Amina Benaissa')
        ->status->toBe(AccountStatus::Active)
        ->locale->toBe(Locale::Ar)
        ->email_verified_at->not->toBeNull()
        ->consent_version->toBe(config('asr.privacy.consent_version'))
        ->privacy_consent_at->not->toBeNull()
        ->terms_accepted_at->not->toBeNull()
        ->and($student->primaryRole())->toBe(Role::Student)
        ->and($student->causes()->pluck('causes.id')->sort()->values()->all())->toBe($causes->pluck('id')->sort()->values()->all());

    expect($student->profile)
        ->member_type->toBe(MemberType::Student)
        ->level->toBe(AcademicLevel::L2)
        ->student_id->toBe('202447001234')
        ->employee_id->toBeNull()
        ->faculty_id->toBe($department->faculty_id)
        ->department_id->toBe($department->id)
        ->phone->toBe('0661234567')
        ->skills->toBe(['التصميم الجرافيكي', 'القيادة']);

    Notification::assertNotSentTo($student, QueuedVerifyEmail::class);
    Notification::assertNotSentTo($admin, NewTeacherAwaitingApproval::class);
});

it('opens the page the visitor wanted before signing up', function (): void {
    Notification::fake();
    $department = Department::factory()->create();

    $this->withSession(['url.intended' => url('/student/onboarding')])
        ->post(route('register.store'), studentRegistration($department))
        ->assertRedirect(url('/student/onboarding'));
});

it('stores the language the member registered in', function (): void {
    Notification::fake();
    $department = Department::factory()->create();

    $this->withSession(['locale' => 'fr'])
        ->post(route('register.store'), studentRegistration($department));

    expect(User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->value('locale'))->toBe(Locale::Fr);
});

it('registers a teacher as pending and notifies the active administrators', function (): void {
    Notification::fake();
    $admins = collect([createUser(Role::Admin), createUser(Role::Admin)]);
    $suspendedAdmin = User::factory()->admin()->suspended()->create();
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, [
        'member_type' => 'teacher',
        'email' => 'youcef.bahmed@univ-ghardaia.dz',
        'employee_id' => 'ens-00412',
    ]))->assertRedirect(route('account.pending'));

    $teacher = User::query()->where('email', 'youcef.bahmed@univ-ghardaia.dz')->firstOrFail();

    Notification::assertNotSentTo($teacher, QueuedVerifyEmail::class);

    expect($teacher->status)->toBe(AccountStatus::Pending)
        ->and($teacher->hasVerifiedEmail())->toBeTrue()
        ->and($teacher->primaryRole())->toBe(Role::Teacher)
        ->and($teacher->profile)
        ->member_type->toBe(MemberType::Teacher)
        ->employee_id->toBe('ENS-00412')
        ->level->toBeNull()
        ->student_id->toBeNull();

    foreach ($admins as $admin) {
        Notification::assertSentTo(
            $admin,
            NewTeacherAwaitingApproval::class,
            fn (NewTeacherAwaitingApproval $notification): bool => $notification->member->is($teacher),
        );
    }

    Notification::assertNotSentTo($suspendedAdmin, NewTeacherAwaitingApproval::class);
});

it('activates teachers at once when their approval is not required', function (): void {
    Notification::fake();
    primaryInstitution()->update(['teachers_require_approval' => false]);
    $admin = createUser(Role::Admin);
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, ['member_type' => 'teacher']));

    expect(User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->firstOrFail()->status)->toBe(AccountStatus::Active);
    Notification::assertNotSentTo($admin, NewTeacherAwaitingApproval::class);
});

it('gives staff members the student role, active unless their approval is required', function (bool $approvalRequired, AccountStatus $status): void {
    Notification::fake();
    primaryInstitution()->update(['staff_require_approval' => $approvalRequired]);
    $admin = createUser(Role::Admin);
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, ['member_type' => 'staff']));

    $staff = User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->firstOrFail();

    expect($staff->status)->toBe($status)
        ->and($staff->primaryRole())->toBe(Role::Student)
        ->and($staff->profile?->member_type)->toBe(MemberType::Staff);

    $approvalRequired
        ? Notification::assertSentTo($admin, NewTeacherAwaitingApproval::class)
        : Notification::assertNotSentTo($admin, NewTeacherAwaitingApproval::class);
})->with([
    'approval not required' => [false, AccountStatus::Active],
    'approval required' => [true, AccountStatus::Pending],
]);

it('rejects a department of another faculty', function (): void {
    $department = Department::factory()->create();
    $otherFacultyDepartment = Department::factory()->create();

    $this->from(route('register'))
        ->post(route('register.store'), studentRegistration($department, ['department_id' => $otherFacultyDepartment->id]))
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors(['department_id' => __('account.register.validation.department_mismatch')]);

    $this->assertGuest();
    expect(User::query()->count())->toBe(0);
});

it('requires the level and the student number from students', function (): void {
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, ['level' => null, 'student_id' => '']))
        ->assertSessionHasErrors([
            'level' => __('account.register.validation.level_required'),
            'student_id' => __('account.register.validation.student_id_required'),
        ]);

    expect(User::query()->count())->toBe(0);
});

it('rejects a student number that is already used', function (): void {
    createUser(Role::Student, [], ['student_id' => '202447001234']);
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department))
        ->assertSessionHasErrors(['student_id' => __('account.register.validation.student_id_taken')]);
});

it('enforces the password rules', function (array $password): void {
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, $password))
        ->assertSessionHasErrors('password');

    expect(User::query()->count())->toBe(0);
})->with([
    'too short' => [['password' => 'Ghar2026', 'password_confirmation' => 'Ghar2026']],
    'no upper-case letter' => [['password' => 'ghardaia2026asr', 'password_confirmation' => 'ghardaia2026asr']],
    'no digit' => [['password' => 'GhardaiaOasisAsr', 'password_confirmation' => 'GhardaiaOasisAsr']],
    'confirmation mismatch' => [['password' => 'Ghardaia2026Asr', 'password_confirmation' => 'Ghardaia2026Asx']],
]);

it('only accepts the whitelisted e-mail domains while domains are restricted', function (): void {
    primaryInstitution()->update(['restrict_email_domains' => true, 'email_domains' => ['univ-ghardaia.dz']]);
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, ['email' => 'amina.benaissa@gmail.com']))
        ->assertSessionHasErrors(['email' => __('account.register.validation.email_domain', [
            'institution' => primaryInstitution()->name,
            'domains' => '@univ-ghardaia.dz',
        ])]);

    expect(User::query()->count())->toBe(0);
});

it('accepts a whitelisted e-mail domain while domains are restricted', function (): void {
    Notification::fake();
    primaryInstitution()->update(['restrict_email_domains' => true, 'email_domains' => ['univ-ghardaia.dz']]);
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department))->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'amina.benaissa@univ-ghardaia.dz')->exists())->toBeTrue();
});

it('accepts any e-mail domain while domains are not restricted', function (): void {
    Notification::fake();
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, ['email' => 'amina.benaissa@gmail.com']))
        ->assertSessionHasNoErrors();

    expect(User::query()->where('email', 'amina.benaissa@gmail.com')->exists())->toBeTrue();
});

it('refuses registrations while registration is closed', function (): void {
    RegistrationSettings::fake(['registration_open' => false]);
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department))
        ->assertSessionHasErrors(['registration' => __('account.register.closed')]);

    $this->get(route('register'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('registration.open', false));

    $this->get(route('login'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('canRegister', false));

    expect(User::query()->count())->toBe(0);
});

it('requires both consents', function (): void {
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, ['privacy_consent' => false, 'terms' => null]))
        ->assertSessionHasErrors([
            'privacy_consent' => __('account.register.validation.privacy_consent_required'),
            'terms' => __('account.register.validation.terms_required'),
        ]);

    expect(User::query()->count())->toBe(0);
});

it('checks the script of each name', function (): void {
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, ['name_ar' => 'Amina Benaissa', 'name' => 'أمينة بن عيسى']))
        ->assertSessionHasErrors([
            'name_ar' => __('account.register.validation.name_ar_script'),
            'name' => __('account.register.validation.name_latin_script'),
        ]);
});

it('rejects a phone number that is not Algerian', function (): void {
    $department = Department::factory()->create();

    $this->post(route('register.store'), studentRegistration($department, ['phone' => '+33 6 12 34 56 78']))
        ->assertSessionHasErrors(['phone' => __('account.register.validation.phone_format')]);
});

it('limits the number of causes and skills', function (): void {
    $department = Department::factory()->create();
    $causes = Cause::factory()->count(9)->create();

    $this->post(route('register.store'), studentRegistration($department, [
        'causes' => $causes->pluck('id')->all(),
        'skills' => array_map(fn (int $index): string => "Skill {$index}", range(1, 11)),
    ]))->assertSessionHasErrors([
        'causes' => __('account.register.validation.causes_max', ['max' => 8]),
        'skills' => __('account.register.validation.skills_max', ['max' => 10]),
    ]);
});

it('rejects inactive causes', function (): void {
    $department = Department::factory()->create();
    $cause = Cause::factory()->inactive()->create();

    $this->post(route('register.store'), studentRegistration($department, ['causes' => [$cause->id]]))
        ->assertSessionHasErrors('causes.0');
});

it('throttles registration attempts from the same connection', function (): void {
    $this->freezeTime();

    foreach (range(1, 10) as $attempt) {
        $this->from(route('register'))->post(route('register.store'), []);
    }

    $this->from(route('register'))
        ->post(route('register.store'), [])
        ->assertRedirect(route('register'))
        ->assertSessionHasErrors(['email' => __('account.throttle.registration', ['seconds' => 60])]);
});

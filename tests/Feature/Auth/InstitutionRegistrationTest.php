<?php

use App\Enums\AccountStatus;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Settings\RegistrationSettings;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/*
 * Registration in one institution (ADR-043, contract §7.4): the form offers the open institutions with their e-mail
 * domains, the request is validated against the chosen institution's faculties, departments, causes, numbers,
 * domain restriction and approval rules, and pending members are reported to that institution's administrators
 * (national administrators when it has none).
 */

/**
 * A valid student registration in the department's institution; override fields per test.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function institutionRegistration(Department $department, array $overrides = []): array
{
    return array_merge([
        'name_ar' => 'أمينة بن عيسى',
        'name' => 'Amina Benaissa',
        'email' => 'amina.benaissa@example.org',
        'password' => 'Ghardaia2026Asr',
        'password_confirmation' => 'Ghardaia2026Asr',
        'institution_id' => $department->institution_id,
        'member_type' => 'student',
        'faculty_id' => $department->faculty_id,
        'department_id' => $department->id,
        'level' => 'l2',
        'student_id' => '202447001234',
        'causes' => [],
        'privacy_consent' => true,
        'terms' => true,
    ], $overrides);
}

function registeredMember(string $email = 'amina.benaissa@example.org'): User
{
    return User::withoutInstitutionScope()->where('email', $email)->firstOrFail();
}

/**
 * Fortify signs the new member in: sign out before the next registration (the routes are for guests only).
 */
function signOutNewMember(): void
{
    auth()->guard('web')->logout();
}

beforeEach(function (): void {
    $this->institution = createInstitution([
        'name' => ['ar' => 'جامعة الواحات التجريبية', 'fr' => 'Université test des oasis', 'en' => 'Oasis Test University'],
        'email_domains' => ['oasis-test.example'],
        'sort_order' => 2,
    ]);
    $this->department = Department::factory()->forInstitution($this->institution)->create();
    $this->primaryDepartment = Department::factory()->create();
});

it('offers every open institution with its domains, faculties and causes', function (): void {
    Institution::factory()->inactive()->create();
    $closed = Institution::factory()->closedToRegistrations()->create();
    Faculty::factory()->forInstitution($closed)->create();
    $sharedCause = Cause::factory()->sdg(4)->create();
    $localCause = Cause::factory()->forInstitution($this->institution)->create();
    $closedCause = Cause::factory()->forInstitution($closed)->create();

    $this->withHeader('Accept-Language', 'fr')
        ->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registration.open', true)
            ->has('institutions', 2)
            ->where('institutions.0.value', primaryInstitution()->id)
            ->where('institutions.0.label', 'Université de Ghardaïa')
            ->where('institutions.1', [
                'value' => $this->institution->id,
                'label' => 'Université test des oasis',
                'email_domains' => ['oasis-test.example'],
                'restricted' => false,
                'teachers_require_approval' => true,
                'staff_require_approval' => false,
            ])
            ->has('faculties', 2)
            ->where('faculties', fn ($faculties): bool => collect($faculties)->pluck('institution')->sort()->values()->all()
                === collect([primaryInstitution()->id, $this->institution->id])->sort()->values()->all())
            ->where('causes', fn ($causes): bool => collect($causes)->pluck('id')->sort()->values()->all()
                === collect([$sharedCause->id, $localCause->id])->sort()->values()->all()));

    expect(Cause::withoutInstitutionScope()->whereKey($closedCause->id)->exists())->toBeTrue();
});

it('registers the member and the profile in the chosen institution', function (): void {
    Notification::fake();
    $sharedCause = Cause::factory()->sdg(3)->create();
    $localCause = Cause::factory()->forInstitution($this->institution)->create();

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'causes' => [$sharedCause->id, $localCause->id],
    ]))->assertSessionHasNoErrors()->assertRedirect(route('verification.notice'));

    $member = registeredMember();

    expect($member->institution_id)->toBe($this->institution->id)
        ->and($member->status)->toBe(AccountStatus::Active)
        ->and($member->profile()->withoutGlobalScopes()->first()?->institution_id)->toBe($this->institution->id)
        ->and($member->causes()->withoutGlobalScopes()->pluck('causes.id')->sort()->values()->all())
        ->toBe(collect([$sharedCause->id, $localCause->id])->sort()->values()->all());
});

it('defaults to the only open institution when the request leaves it out', function (): void {
    Notification::fake();
    $this->institution->update(['registration_open' => false]);

    $data = institutionRegistration($this->primaryDepartment);
    unset($data['institution_id']);

    $this->post(route('register.store'), $data)->assertSessionHasNoErrors();

    expect(registeredMember()->institution_id)->toBe(primaryInstitution()->id);
});

it('asks for the institution when several accept registrations', function (): void {
    $data = institutionRegistration($this->department);
    unset($data['institution_id']);

    $this->post(route('register.store'), $data)
        ->assertSessionHasErrors(['institution_id' => __('account.register.validation.institution_required')]);

    expect(User::withoutInstitutionScope()->where('email', 'amina.benaissa@example.org')->exists())->toBeFalse();
});

it('refuses a faculty, a department or a local cause of another institution', function (): void {
    $foreignCause = Cause::factory()->forInstitution(primaryInstitution())->create();

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'faculty_id' => $this->primaryDepartment->faculty_id,
        'department_id' => $this->primaryDepartment->id,
        'causes' => [$foreignCause->id],
    ]))->assertSessionHasErrors([
        'faculty_id' => __('account.register.validation.faculty_unavailable'),
        'department_id' => __('account.register.validation.department_mismatch'),
        'causes.0',
    ]);

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'department_id' => $this->primaryDepartment->id,
    ]))->assertSessionHasErrors(['department_id']);

    expect(User::withoutInstitutionScope()->where('email', 'amina.benaissa@example.org')->exists())->toBeFalse();
});

it('refuses an institution that is closed, inactive or unknown', function (Closure $makeInstitution): void {
    /** @var Institution $institution */
    $institution = $makeInstitution();
    $department = Department::factory()->forInstitution($institution)->create();

    $this->post(route('register.store'), institutionRegistration($department))
        ->assertSessionHasErrors(['institution_id' => __('account.register.validation.institution_unavailable')]);

    expect(User::withoutInstitutionScope()->where('email', 'amina.benaissa@example.org')->exists())->toBeFalse();
})->with([
    'closed to registrations' => [fn (): Institution => Institution::factory()->closedToRegistrations()->create()],
    'inactive' => [fn (): Institution => Institution::factory()->inactive()->create()],
]);

it('refuses an institution id that does not exist', function (): void {
    $this->post(route('register.store'), institutionRegistration($this->department, ['institution_id' => 999_999]))
        ->assertSessionHasErrors(['institution_id' => __('account.register.validation.institution_unavailable')]);
});

it('keeps student numbers unique inside each institution only', function (): void {
    Notification::fake();
    createUser(Role::Student, [], ['student_id' => '202447001234']);

    $this->post(route('register.store'), institutionRegistration($this->department))->assertSessionHasNoErrors();
    signOutNewMember();

    createUser(Role::Student, ['institution_id' => $this->institution->id], ['student_id' => '202447009999']);

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'email' => 'karima.tiqrarine@example.org',
        'student_id' => '202447009999',
    ]))->assertSessionHasErrors(['student_id' => __('account.register.validation.student_id_taken')]);
});

it('keeps staff numbers unique inside each institution only', function (): void {
    Notification::fake();
    createUser(Role::Teacher, [], ['employee_id' => 'ENS-00412']);

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'member_type' => 'teacher',
        'employee_id' => 'ens-00412',
    ]))->assertSessionHasNoErrors();
    signOutNewMember();

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'email' => 'karima.tiqrarine@example.org',
        'member_type' => 'teacher',
        'employee_id' => 'ENS-00412',
    ]))->assertSessionHasErrors(['employee_id' => __('account.register.validation.employee_id_taken')]);
});

it('applies the e-mail domain restriction of the chosen institution only', function (): void {
    Notification::fake();
    $this->institution->update(['restrict_email_domains' => true]);

    $this->post(route('register.store'), institutionRegistration($this->department, ['email' => 'amina.benaissa@gmail.com']))
        ->assertSessionHasErrors(['email' => __('account.register.validation.email_domain', [
            'institution' => $this->institution->refresh()->name,
            'domains' => '@oasis-test.example',
        ])]);

    $this->post(route('register.store'), institutionRegistration($this->primaryDepartment, ['email' => 'amina.benaissa@gmail.com']))
        ->assertSessionHasNoErrors();
    signOutNewMember();

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'email' => 'Karima.Tiqrarine@Oasis-Test.example',
        'student_id' => '202447005678',
    ]))->assertSessionHasNoErrors();

    expect(registeredMember('amina.benaissa@gmail.com')->institution_id)->toBe(primaryInstitution()->id)
        ->and(registeredMember('karima.tiqrarine@oasis-test.example')->institution_id)->toBe($this->institution->id);
});

it('follows the approval rules of the chosen institution', function (): void {
    Notification::fake();
    $this->institution->update(['teachers_require_approval' => false, 'staff_require_approval' => true]);

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'member_type' => 'teacher',
        'email' => 'teacher.oasis@example.org',
    ]))->assertSessionHasNoErrors();
    signOutNewMember();

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'member_type' => 'staff',
        'email' => 'staff.oasis@example.org',
    ]))->assertSessionHasNoErrors();
    signOutNewMember();

    $this->post(route('register.store'), institutionRegistration($this->primaryDepartment, [
        'member_type' => 'teacher',
        'email' => 'teacher.ghardaia@example.org',
    ]))->assertSessionHasNoErrors();

    expect(registeredMember('teacher.oasis@example.org')->status)->toBe(AccountStatus::Active)
        ->and(registeredMember('staff.oasis@example.org')->status)->toBe(AccountStatus::Pending)
        ->and(registeredMember('teacher.ghardaia@example.org')->status)->toBe(AccountStatus::Pending);
});

it('closes the registration everywhere with the platform-wide switch', function (): void {
    RegistrationSettings::fake(['registration_open' => false]);

    $this->get(route('register'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registration.open', false)
            ->where('institutions', []));

    $this->post(route('register.store'), institutionRegistration($this->department))
        ->assertSessionHasErrors(['registration' => __('account.register.closed')]);
});

it('closes the registration when no institution accepts registrations', function (): void {
    Institution::withoutGlobalScopes()->update(['registration_open' => false]);

    $this->get(route('login'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('canRegister', false));

    $this->get(route('register'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registration.open', false)
            ->where('institutions', [])
            ->where('faculties', []));

    $this->post(route('register.store'), institutionRegistration($this->department))
        ->assertSessionHasErrors(['registration' => __('account.register.closed')]);
});

it('hides an institution closed to registrations while the others stay open', function (): void {
    $this->institution->update(['registration_open' => false]);

    $this->get(route('register'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('registration.open', true)
            ->has('institutions', 1)
            ->where('institutions.0.value', primaryInstitution()->id)
            ->where('faculties', fn ($faculties): bool => collect($faculties)->pluck('institution')->unique()->values()->all() === [primaryInstitution()->id]));
});

it('notifies the administrators of the member institution who may approve accounts', function (): void {
    Notification::fake();
    $ownAdministrator = createUser(Role::InstitutionAdmin, ['institution_id' => $this->institution->id]);
    $suspendedAdministrator = User::factory()->institutionAdmin()->forInstitution($this->institution)->suspended()->create();
    $otherInstitutionAdministrator = createUser(Role::InstitutionAdmin);
    $nationalAdministrator = createUser(Role::Admin);

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'member_type' => 'teacher',
        'employee_id' => 'ENS-00412',
    ]))->assertSessionHasNoErrors();

    $teacher = registeredMember();

    expect($teacher->status)->toBe(AccountStatus::Pending);

    Notification::assertSentTo(
        $ownAdministrator,
        NewTeacherAwaitingApproval::class,
        fn (NewTeacherAwaitingApproval $notification): bool => $notification->member->is($teacher),
    );
    Notification::assertNotSentTo($suspendedAdministrator, NewTeacherAwaitingApproval::class);
    Notification::assertNotSentTo($otherInstitutionAdministrator, NewTeacherAwaitingApproval::class);
    Notification::assertNotSentTo($nationalAdministrator, NewTeacherAwaitingApproval::class);
});

it('notifies the national administrators when the member institution has no administrator', function (): void {
    Notification::fake();
    $nationalAdministrator = createUser(Role::Admin);
    $suspendedNationalAdministrator = User::factory()->admin()->suspended()->create();
    $otherInstitutionAdministrator = createUser(Role::InstitutionAdmin);
    User::factory()->institutionAdmin()->forInstitution($this->institution)->suspended()->create();

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'member_type' => 'teacher',
    ]))->assertSessionHasNoErrors();

    Notification::assertSentTo($nationalAdministrator, NewTeacherAwaitingApproval::class);
    Notification::assertNotSentTo($suspendedNationalAdministrator, NewTeacherAwaitingApproval::class);
    Notification::assertNotSentTo($otherInstitutionAdministrator, NewTeacherAwaitingApproval::class);
});

it('does not count an institution administrator stripped of the approval permission', function (): void {
    Notification::fake();
    $nationalAdministrator = createUser(Role::Admin);
    $administrator = createUser(Role::InstitutionAdmin, ['institution_id' => $this->institution->id]);
    RoleModel::findByName(Role::InstitutionAdmin->value)->revokePermissionTo('Approve:User');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->post(route('register.store'), institutionRegistration($this->department, [
        'member_type' => 'teacher',
    ]))->assertSessionHasNoErrors();

    Notification::assertNotSentTo($administrator, NewTeacherAwaitingApproval::class);
    Notification::assertSentTo($nationalAdministrator, NewTeacherAwaitingApproval::class);
});

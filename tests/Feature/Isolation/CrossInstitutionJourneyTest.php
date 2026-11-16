<?php

use App\Actions\Members\GraduateMember;
use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\Role;
use App\Filament\Admin\Resources\PartnerApplications\Pages\ListPartnerApplications;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Filament\Admin\Resources\Users\Pages\ListUsers;
use App\Filament\Admin\Resources\Users\Pages\ViewUser;
use App\Filament\Admin\Resources\Users\UserResource;
use App\Filament\Partner\Pages\OrganizationProfile;
use App\Models\Activity;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Notifications\Partners\NewPartnerApplication;
use App\Notifications\Partners\PartnerApplicationApproved;
use App\Support\Alumni\GraduationYear;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Sleep;
use Livewire\Livewire;
use STS\FilamentImpersonate\Facades\Impersonation;
use Tests\Feature\Admin\Isolation\Support\TwoInstitutions;
use Tests\Feature\Integration\Support\Journey;
use Tests\Feature\PartnerApplications\Support\PartnerApplicationPayload;

/*
 * Phase 2 journeys across institutions (contract §9.3, Integrator): each one crosses several tracks end to end with
 * the real HTTP stack, middleware and notifications (sync queue), on the two-institution fixture of the isolation
 * suite (A is the primary institution, B a second one).
 */

beforeEach(function (): void {
    Sleep::fake();
    Filament::setCurrentPanel('admin');

    $this->world = TwoInstitutions::create();
});

it('takes a registration in B to its approval by B\'s administrator, unseen by A', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;

    // T4: a teacher registers in institution B (teachers need an approval by default).
    $this->post(route('register.store'), Journey::registration($world->department['b'], [
        'name_ar' => 'يوسف باحمد',
        'name' => 'Youcef Bahmed',
        'email' => 'youcef.bahmed@oasis.example',
        'member_type' => 'teacher',
        'employee_id' => 'ENS-00412',
        'level' => null,
        'student_id' => null,
    ]))->assertSessionHasNoErrors()->assertRedirect(route('verification.notice'));

    // A fresh browser for the administrators (the session keeps the new member's password hash otherwise).
    Journey::signOut();
    $this->flushSession();

    $teacher = User::withoutInstitutionScope()->where('email', 'youcef.bahmed@oasis.example')->sole();

    expect($teacher->institution_id)->toBe($world->b->id)
        ->and($teacher->status)->toBe(AccountStatus::Pending)
        ->and($teacher->primaryRole())->toBe(Role::Teacher);

    // Only B's administrators are told; A's administrators and the national administrator are not.
    expect($world->admin['b']->notifications()->where('type', NewTeacherAwaitingApproval::class)->count())->toBe(1)
        ->and($world->otherAdmin['b']->notifications()->where('type', NewTeacherAwaitingApproval::class)->count())->toBe(1)
        ->and($world->admin['a']->notifications()->where('type', NewTeacherAwaitingApproval::class)->exists())->toBeFalse()
        ->and($world->national->notifications()->where('type', NewTeacherAwaitingApproval::class)->exists())->toBeFalse();

    // A's administrator can neither open nor list the request.
    $this->actingAs($world->admin['a'])
        ->get(UserResource::getUrl('view', ['record' => $teacher]))
        ->assertNotFound();

    Livewire::test(ListUsers::class)->assertCanNotSeeTableRecords([$teacher]);

    expect($world->admin['a']->can('approve', $teacher))->toBeFalse();

    // B's administrator follows the bell link and approves the account.
    $this->actingAs($world->admin['b']);

    $request = $world->admin['b']->notifications()->where('type', NewTeacherAwaitingApproval::class)->sole();
    $link = route('filament.admin.resources.users.view', ['record' => $teacher]);

    expect(collect(data_get($request->data, 'actions'))->pluck('url')->all())->toContain($link);

    $this->get($link)->assertOk()->assertSeeText('Youcef Bahmed');

    Livewire::test(ViewUser::class, ['record' => $teacher->getRouteKey()])
        ->assertActionVisible('approve')
        ->callAction('approve')
        ->assertHasNoErrors()
        ->assertNotified(__('admin.users.actions.approve.success'));

    $approval = Activity::query()->forSubject($teacher)->where('event', 'approved')->sole();

    expect($teacher->refresh()->status)->toBe(AccountStatus::Active)
        ->and($teacher->approved_by)->toBe($world->admin['b']->id)
        ->and($approval->institution_id)->toBe($world->b->id);

    // A's audit trail never shows the decision.
    $this->actingAs($world->admin['a']);

    expect(Activity::query()->forSubject($teacher)->exists())->toBeFalse();
});

it('takes a partner application from the public form to the partner panel, approved by a switched national admin', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;

    // T5: a guest applies through the public form.
    $this->post(route('partners.apply.store'), PartnerApplicationPayload::valid([
        'organization_name' => 'Coopérative des Palmiers (démo)',
        'organization_type' => OrganizationType::Cooperative->value,
        'contact_email' => 'Samira.Test@Example.com',
    ]))->assertSessionHasNoErrors()->assertRedirect(route('partners.apply.create'));

    $application = PartnerApplication::query()->sole();

    expect($application->status)->toBe(PartnerApplicationStatus::Pending)
        ->and($application->contact_email)->toBe('samira.test@example.com');

    // Reviewers are national administrators only: institution administrators are never told.
    expect($world->admin['a']->notifications()->where('type', NewPartnerApplication::class)->exists())->toBeFalse()
        ->and($world->admin['b']->notifications()->where('type', NewPartnerApplication::class)->exists())->toBeFalse();

    $bell = $world->national->notifications()->where('type', NewPartnerApplication::class)->sole();
    $reviewLink = collect(data_get($bell->data, 'actions'))->pluck('url')->sole();

    expect($reviewLink)->toBe(PartnerApplicationResource::getUrl('index', panel: 'admin'));

    // T1: the national administrator switches to institution B, then follows the bell link (T3).
    $this->actingAs($world->national)
        ->post(route('institution.switch'), ['institution' => $world->b->uuid])
        ->assertSessionHas(CurrentInstitution::SESSION_KEY, $world->b->id);

    $this->get($reviewLink)->assertOk()->assertSeeText('Coopérative des Palmiers (démo)');

    // The institution administrators cannot reach the review at all.
    $this->actingAs($world->admin['b'])->get($reviewLink)->assertForbidden();

    Notification::fake();
    $world->viewAsNational($world->b);

    Livewire::test(ListPartnerApplications::class)
        ->callAction(TestAction::make('approve')->table($application), data: [
            'name' => ['ar' => 'تعاونية النخيل', 'fr' => 'Coopérative des Palmiers', 'en' => 'Palm Cooperative'],
            'type' => OrganizationType::Cooperative->value,
            'tier' => null,
            'is_public' => false,
        ])
        ->assertHasNoActionErrors()
        ->assertNotified(__('partners.applications.actions.approve.success'));

    $partner = User::withoutInstitutionScope()->where('email', 'samira.test@example.com')->sole();
    $organization = Organization::query()->findOrFail($application->refresh()->organization_id);

    // Approved while viewing B, yet the partner and the organisation stay platform-level.
    expect($partner->institution_id)->toBeNull()
        ->and($partner->primaryRole())->toBe(Role::Partner)
        ->and($partner->primaryOrganization()?->is($organization))->toBeTrue()
        ->and($organization->is_public)->toBeFalse()
        ->and(CurrentInstitution::instance()->id())->toBe($world->b->id)
        ->and(Activity::query()->withoutGlobalScopes()->forSubject($application)->where('event', 'approved')->sole()->institution_id)->toBeNull();

    $invitationUrl = null;
    Notification::assertSentTo($application, PartnerApplicationApproved::class, function (PartnerApplicationApproved $notification) use (&$invitationUrl): bool {
        $invitationUrl = $notification->invitationUrl;

        return true;
    });

    // T3: the single-use invitation verifies the address and forwards to Fortify's reset page (in a fresh browser).
    Journey::signOut();
    $this->flushSession();

    $forward = $this->get((string) $invitationUrl)->assertRedirect();
    $location = (string) $forward->headers->get('Location');
    $token = basename((string) parse_url($location, PHP_URL_PATH));

    expect($location)->toStartWith(url('/reset-password/'))
        ->and($partner->refresh()->hasVerifiedEmail())->toBeTrue();

    $this->get((string) $invitationUrl)->assertForbidden();

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => 'samira.test@example.com',
        'password' => Journey::PASSWORD,
        'password_confirmation' => Journey::PASSWORD,
    ])->assertSessionHasNoErrors()->assertRedirect();

    // The partner signs in and lands on the partner panel, then opens the organisation profile.
    $this->post(route('login.store'), ['email' => 'samira.test@example.com', 'password' => Journey::PASSWORD])
        ->assertRedirect(url('/partner'));

    $this->get('/partner')->assertOk()->assertSeeText($organization->getTranslation('name', $partner->locale->value));
    $this->get(OrganizationProfile::getUrl(panel: 'partner'))->assertOk();
    $this->get('/admin')->assertRedirect(url('/partner'));
    $this->get('/student')->assertRedirect(url('/partner'));
});

it('graduates in bulk the students of A only, and the graduates keep the student hub', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;
    Notification::fake();

    $secondStudentOfA = CurrentInstitution::instance()->runUnrestricted(fn (): User => User::factory()
        ->forInstitution($world->a)
        ->student(['faculty_id' => $world->faculty['a']->id, 'department_id' => $world->department['a']->id])
        ->create());

    $this->actingAs($world->admin['a']);

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$world->student['a']->id, $secondStudentOfA->id, $world->student['b']->id, $world->teacher['a']->id])
        ->callAction(TestAction::make('graduate')->table()->bulk(), data: ['graduation_year' => GraduationYear::default()])
        ->assertHasNoFormErrors();

    $unscopedProfile = ['profile' => fn ($query) => $query->withoutGlobalScopes()];
    $graduates = User::withoutInstitutionScope()->with($unscopedProfile)->whereKey([$world->student['a']->id, $secondStudentOfA->id])->get();

    $graduates->each(fn (User $graduate) => expect($graduate->profile?->member_type)->toBe(MemberType::Alumni)
        ->and($graduate->profile?->faculty_id)->toBe($world->faculty['a']->id));

    $studentOfB = User::withoutInstitutionScope()->with($unscopedProfile)->findOrFail($world->student['b']->id);
    $teacherOfA = User::withoutInstitutionScope()->with($unscopedProfile)->findOrFail($world->teacher['a']->id);

    expect($studentOfB->profile?->member_type)->toBe(MemberType::Student)
        ->and($teacherOfA->profile?->member_type)->toBe(MemberType::Teacher)
        ->and(Activity::withoutGlobalScopes()->where('event', GraduateMember::EVENT)->whereIn('subject_id', $graduates->modelKeys())->pluck('institution_id')->unique()->all())
        ->toBe([$world->a->id])
        ->and(Activity::withoutGlobalScopes()->where('event', GraduateMember::EVENT)->where('subject_id', $studentOfB->id)->exists())->toBeFalse();

    // T6: alumni keep the student hub, with the alumni card.
    $graduate = $graduates->first();
    $this->actingAs($graduate);

    $this->get('/student')
        ->assertOk()
        ->assertSeeText(__('alumni.card.heading', ['year' => GraduationYear::default()], $graduate->locale->value));
    $this->get('/teacher')->assertRedirect(url('/student'));
});

it('lets a switched national admin impersonate a member of B and come back, then refuses A\'s admin', function (): void {
    /** @var TwoInstitutions $world */
    $world = $this->world;

    $world->viewAsNational($world->b);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$world->student['b']])
        ->assertCanNotSeeTableRecords([$world->student['a']])
        ->callAction(TestAction::make('impersonate')->table($world->student['b']))
        ->assertRedirect($world->student['b']->homeUrl());

    expect(auth()->id())->toBe($world->student['b']->id)
        ->and(Impersonation::isImpersonating())->toBeTrue();

    $this->get('/student')->assertOk();
    $this->get(route('filament-impersonate.leave'))->assertRedirect();

    expect(auth()->id())->toBe($world->national->id)
        ->and(CurrentInstitution::instance()->mode())->not->toBe(InstitutionMode::Member)
        ->and(Activity::query()->withoutGlobalScopes()->forSubject($world->student['b'])->where('event', 'impersonation_ended')->sole()->causer_id)
        ->toBe($world->national->id);

    // The national administrator keeps working after leaving.
    $this->get(UserResource::getUrl('index', panel: 'admin'))->assertOk();

    // A's institution administrator can impersonate neither B's members nor the national administrator.
    expect($world->admin['a']->can('impersonate', $world->student['b']))->toBeFalse()
        ->and($world->admin['a']->can('impersonate', $world->national))->toBeFalse()
        ->and($world->admin['a']->can('impersonate', $world->otherAdmin['a']))->toBeFalse()
        ->and($world->admin['a']->can('impersonate', $world->student['a']))->toBeTrue();
});

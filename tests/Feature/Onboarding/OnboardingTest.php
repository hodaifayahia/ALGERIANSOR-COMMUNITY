<?php

use App\Enums\Role;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Filament\Shared\Pages\Onboarding;
use App\Filament\Shared\Pages\Security;
use App\Filament\Student\Pages\Dashboard as StudentDashboard;
use App\Filament\Teacher\Pages\Dashboard as TeacherDashboard;
use App\Models\Cause;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/*
 * The first-login wizard of teachers and students: photo, interests, spaces preview, first action.
 */

it('keeps members on the wizard until they finish it, then opens their hub', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();
    $cause = Cause::factory()->create();

    $this->actingAs($student)->get('/student')->assertRedirect(Onboarding::getUrl(panel: 'student'));

    Filament::setCurrentPanel('student');
    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->call('finish')
        ->assertHasNoFormErrors();

    $this->get('/student')->assertOk();
});

it('lets members skip the photo step', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->goToNextWizardStep()
        ->assertHasNoFormErrors()
        ->assertWizardCurrentStep(2);
});

it('asks for at least one cause before leaving the interests step', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();
    Cause::factory()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => []])
        ->goToWizardStep(3)
        ->assertHasFormErrors(['causes' => 'required'])
        ->assertWizardCurrentStep(2)
        ->assertSeeText(__('onboarding.validation.causes_required'));
});

it('accepts at most the configured number of causes', function (): void {
    config(['asr.registration.max_causes' => 2]);
    $student = User::factory()->student()->notOnboarded()->create();
    $causes = Cause::factory()->count(3)->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => $causes->map(fn (Cause $cause): string => (string) $cause->id)->all()])
        ->goToWizardStep(3)
        ->assertHasFormErrors(['causes' => 'max'])
        ->assertSeeText(__('profile.validation.causes_max', ['max' => 2]));
});

it('refuses causes that are not active', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();
    $inactiveCause = Cause::factory()->inactive()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $inactiveCause->id]])
        ->call('finish')
        ->assertHasFormErrors(['causes.0' => 'in']);

    expect($student->refresh()->onboarded_at)->toBeNull()
        ->and($student->causes()->count())->toBe(0);
});

it('previews the spaces from the chosen interests', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();
    $cause = Cause::factory()->sdg(7)->create([
        'name' => ['ar' => 'طاقة نظيفة وبأسعار معقولة', 'fr' => 'Énergie propre', 'en' => 'Affordable and Clean Energy'],
        'short_name' => ['ar' => 'الطاقة النظيفة', 'fr' => 'Énergie propre', 'en' => 'Clean Energy'],
    ]);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->goToWizardStep(3)
        ->assertHasNoFormErrors()
        ->assertWizardCurrentStep(3)
        ->assertSeeText(__('onboarding.steps.spaces.heading', [], 'ar'))
        ->assertSeeText('الطاقة النظيفة')
        ->assertDontSeeText(__('onboarding.steps.spaces.teacher.heading', [], 'ar'));
});

it('tells teachers they will create their own space', function (): void {
    $teacher = User::factory()->teacher()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('teacher');
    $this->actingAs($teacher);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->goToWizardStep(3)
        ->assertSeeText(__('onboarding.steps.spaces.teacher.heading', [], 'ar'));
});

it('saves the interests, marks the onboarding done and opens the hub', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();
    [$oasis, $water, $unchosen] = Cause::factory()->count(3)->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $oasis->id, (string) $water->id]])
        ->call('finish')
        ->assertHasNoFormErrors()
        ->assertNotified(__('onboarding.notifications.finished.title', [], 'ar'))
        ->assertRedirect(StudentDashboard::getUrl(panel: 'student'));

    expect($student->refresh()->onboarded_at)->not->toBeNull()
        ->and($student->causes()->pluck('causes.id')->sort()->values()->all())->toBe([$oasis->id, $water->id]);
});

it('records the consent of members whose account was created without one', function (): void {
    $student = User::factory()->student()->notOnboarded()->create([
        'privacy_consent_at' => null,
        'terms_accepted_at' => null,
        'consent_version' => null,
    ]);
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->assertActionHidden('skip')
        ->fillForm(['causes' => [(string) $cause->id]])
        ->call('finish')
        ->assertHasFormErrors(['privacy_consent' => 'accepted', 'terms' => 'accepted']);

    expect($student->refresh())
        ->onboarded_at->toBeNull()
        ->consent_version->toBeNull();

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id], 'privacy_consent' => true, 'terms' => true])
        ->call('finish')
        ->assertHasNoFormErrors();

    expect($student->refresh())
        ->onboarded_at->not->toBeNull()
        ->privacy_consent_at->not->toBeNull()
        ->terms_accepted_at->not->toBeNull()
        ->consent_version->toBe((string) config('asr.privacy.consent_version'));
});

it('finishes the wizard of teachers in the teacher panel', function (): void {
    $teacher = User::factory()->teacher()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('teacher');
    $this->actingAs($teacher);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->call('finish')
        ->assertRedirect(TeacherDashboard::getUrl(panel: 'teacher'));

    expect($teacher->refresh()->onboarded_at)->not->toBeNull();
});

it('opens the first action the member chose', function (string $destination, Closure $expectedUrl): void {
    $student = User::factory()->student()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->call('finish', $destination)
        ->assertRedirect($expectedUrl());

    expect($student->refresh()->onboarded_at)->not->toBeNull();
})->with([
    'profile' => ['profile', fn (): string => EditProfile::getUrl(panel: 'student')],
    'security' => ['security', fn (): string => Security::getUrl(panel: 'student')],
    'programme' => ['programme', fn (): string => StudentDashboard::getUrl(panel: 'student').'#programme'],
    'unknown destination' => ['https://evil.example', fn (): string => StudentDashboard::getUrl(panel: 'student')],
]);

it('stores the uploaded photo in the avatar collection', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $student = User::factory()->student()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm([
            'avatar' => UploadedFile::fake()->image('portrait.jpg', 400, 400),
            'causes' => [(string) $cause->id],
        ])
        ->call('finish')
        ->assertHasNoFormErrors();

    $avatar = $student->refresh()->getFirstMedia(User::AVATAR_COLLECTION);

    expect($avatar)->not->toBeNull()
        ->and($avatar?->disk)->toBe('local')
        ->and($avatar?->hasGeneratedConversion('thumb'))->toBeTrue();

    Storage::disk('local')->assertExists((string) $avatar?->getPathRelativeToRoot());
    Storage::disk('public')->assertExists((string) $avatar?->getPathRelativeToRoot('thumb'));
});

it('refuses photos over the size limit', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    config(['asr.uploads.avatar_max_kb' => 100]);
    $student = User::factory()->student()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm([
            'avatar' => UploadedFile::fake()->image('portrait.jpg', 400, 400)->size(500),
            'causes' => [(string) $cause->id],
        ])
        ->call('finish')
        ->assertHasFormErrors(['avatar']);

    expect($student->refresh()->getFirstMedia(User::AVATAR_COLLECTION))->toBeNull()
        ->and($student->onboarded_at)->toBeNull();
});

it('lets members skip the wizard, which marks the onboarding done without saving anything else', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->fillForm(['causes' => [(string) $cause->id]])
        ->callAction('skip')
        ->assertNotified(__('onboarding.notifications.skipped.title', [], 'ar'))
        ->assertRedirect(StudentDashboard::getUrl(panel: 'student'));

    expect($student->refresh()->onboarded_at)->not->toBeNull()
        ->and($student->causes()->count())->toBe(0);
});

it('pre-selects the causes chosen at registration', function (): void {
    $student = User::factory()->student()->notOnboarded()->create();
    $cause = Cause::factory()->create();
    $student->causes()->attach($cause);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->assertSchemaStateSet(['causes' => [(string) $cause->id]]);
});

it('sends members who already finished the wizard to their hub', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Onboarding::class)
        ->assertRedirect(StudentDashboard::getUrl(panel: 'student'));
});

it('closes the wizard to administrators', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->notOnboarded()->create();

    $this->actingAs($admin)->get('/admin/onboarding')->assertForbidden();

    Filament::setCurrentPanel('admin');
    expect(Onboarding::canAccess())->toBeFalse();
});

it('renders the wizard in the member language', function (string $locale): void {
    $student = User::factory()->student()->notOnboarded()->create(['locale' => $locale]);

    $this->actingAs($student)
        ->get('/student/onboarding')
        ->assertOk()
        ->assertSeeText(__('onboarding.welcome.heading', [], $locale))
        ->assertSeeText(__('onboarding.steps.photo.heading', [], $locale))
        ->assertSeeText(__('onboarding.actions.skip.label', [], $locale));
})->with(['ar', 'fr', 'en']);

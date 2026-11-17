<?php

use App\Enums\AcademicLevel;
use App\Enums\Locale;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use App\Filament\Shared\Pages\Auth\EditProfile;
use App\Http\Middleware\SetLocale;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use App\Rules\ProfileFields;
use Filament\Auth\Notifications\NoticeOfEmailChangeRequest;
use Filament\Auth\Notifications\VerifyEmailChange;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

/*
 * The profile page shared by the three panels (App\Filament\Shared\Pages\Auth\EditProfile).
 */

/**
 * Save a new e-mail address on the profile page of the student panel, as the given member.
 */
function profileRequestEmailChange(User $member, string $typedEmail): void
{
    Filament::setCurrentPanel('student');
    actingAs($member);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => $typedEmail, 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasNoFormErrors();
}

/**
 * The confirmation link Filament e-mailed to the new address (Notification::fake() must be active).
 */
function profileEmailChangeConfirmationUrl(): string
{
    return Notification::sent(new AnonymousNotifiable, VerifyEmailChange::class)->sole()->url;
}

it('renders the five sections of the profile in the member language', function (string $locale): void {
    $student = createUser(Role::Student, ['locale' => $locale]);

    $this->actingAs($student)
        ->get('/student/profile')
        ->assertOk()
        ->assertSeeText(__('profile.sections.identity.heading', [], $locale))
        ->assertSeeText(__('profile.sections.academic.heading', [], $locale))
        ->assertSeeText(__('profile.sections.interests.heading', [], $locale))
        ->assertSeeText(__('profile.sections.preferences.heading', [], $locale))
        ->assertSeeText(__('profile.sections.password.heading', [], $locale));
})->with(['ar', 'fr', 'en']);

it('saves the identity, academic details, interests and preferences', function (): void {
    $student = createUser(Role::Student);
    $faculty = Faculty::factory()->create();
    $department = Department::factory()->for($faculty)->create();
    $cause = Cause::factory()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'name_ar' => 'أمينة بن عيسى',
            'name' => 'Amina Benaissa',
            'phone' => '0661 23 45 67',
            'faculty_id' => $faculty->id,
            'department_id' => $department->id,
            'level' => AcademicLevel::M1->value,
            'student_id' => '202147000123',
            'causes' => [(string) $cause->id],
            'bio' => 'طالبة شغوفة بالعمل التطوعي.',
            'skills' => ['التصوير الفوتوغرافي', 'الترجمة'],
            'visibility' => ProfileVisibility::Private->value,
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified(__('profile.notifications.saved', [], 'ar'));

    $student->refresh();
    $profile = $student->profile;

    expect($student->name_ar)->toBe('أمينة بن عيسى')
        ->and($student->name)->toBe('Amina Benaissa')
        ->and($student->causes()->pluck('causes.id')->all())->toBe([$cause->id]);

    expect($profile)
        ->phone->toBe('0661234567')
        ->faculty_id->toBe($faculty->id)
        ->department_id->toBe($department->id)
        ->level->toBe(AcademicLevel::M1)
        ->student_id->toBe('202147000123')
        ->bio->toBe('طالبة شغوفة بالعمل التطوعي.')
        ->skills->toBe(['التصوير الفوتوغرافي', 'الترجمة'])
        ->visibility->toBe(ProfileVisibility::Private);
});

it('refuses a department that does not belong to the selected faculty', function (): void {
    $student = createUser(Role::Student);
    $faculty = Faculty::factory()->create();
    $otherDepartment = Department::factory()->create();
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'faculty_id' => $faculty->id,
            'department_id' => $otherDepartment->id,
        ])
        ->call('save')
        ->assertHasFormErrors(['department_id'])
        ->assertSeeText(__('profile.validation.department_faculty', [], 'ar'));

    expect($student->profile?->refresh()->department_id)->not->toBe($otherDepartment->id);
});

it('normalises Algerian mobile numbers', function (string $typed, string $stored): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['phone' => $typed])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->profile?->refresh()->phone)->toBe($stored);
})->with([
    'spaces' => ['0551 23 45 67', '0551234567'],
    'dashes' => ['0770-12-34-56', '0770123456'],
    'international prefix' => ['+213 661 23 45 67', '0661234567'],
    'international 00 prefix' => ['00213 551234567', '0551234567'],
]);

it('refuses phone numbers that are not Algerian mobile numbers', function (string $phone): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['phone' => $phone])
        ->call('save')
        ->assertHasFormErrors(['phone'])
        ->assertSeeText(__('profile.validation.phone', [], 'ar'));
})->with([
    'landline' => ['029 88 12 34'],
    'too short' => ['055123'],
    'letters' => ['05 51 AB CD EF'],
]);

it('keeps the current e-mail address until the new one is confirmed, and writes to both', function (): void {
    Notification::fake();
    $student = createUser(Role::Student);
    $currentEmail = $student->email;
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'email' => 'amina.benaissa@univ-ghardaia.dz',
            'currentPassword' => 'password',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNoRedirect()
        ->assertSet('data.email', $currentEmail)
        ->assertNotified(__('filament-panels::auth/pages/edit-profile.notifications.email_change_verification_sent.title', ['email' => 'amina.benaissa@univ-ghardaia.dz'], 'ar'));

    // The member keeps signing in with the current, verified address and stays in the panel.
    expect($student->refresh()->email)->toBe($currentEmail)
        ->and($student->hasVerifiedEmail())->toBeTrue();

    $this->get('/student/profile')->assertOk();

    Notification::assertSentTo($student, NoticeOfEmailChangeRequest::class, fn (NoticeOfEmailChangeRequest $notice): bool => $notice->newEmail === 'amina.benaissa@univ-ghardaia.dz');
    Notification::assertSentOnDemand(VerifyEmailChange::class, fn (VerifyEmailChange $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'amina.benaissa@univ-ghardaia.dz');

    // Only these two, whatever class sends account verification e-mails: the current address stays verified.
    Notification::assertCount(2);
});

it('switches to the new e-mail address, verified, once the member opens the confirmation link', function (): void {
    Notification::fake();
    $student = createUser(Role::Student);

    profileRequestEmailChange($student, 'amina.benaissa@univ-ghardaia.dz');

    $this->get(profileEmailChangeConfirmationUrl())->assertRedirect(EditProfile::getUrl(panel: 'student'));

    expect($student->refresh()->email)->toBe('amina.benaissa@univ-ghardaia.dz')
        ->and($student->hasVerifiedEmail())->toBeTrue();
});

it('applies the e-mail change confirmation of a member who has not finished the onboarding', function (): void {
    Notification::fake();
    $student = User::factory()->student()->notOnboarded()->create();

    profileRequestEmailChange($student, 'amina.benaissa@univ-ghardaia.dz');

    $this->get(profileEmailChangeConfirmationUrl())->assertRedirect(EditProfile::getUrl(panel: 'student'));

    expect($student->refresh()->email)->toBe('amina.benaissa@univ-ghardaia.dz');
});

it('writes the e-mail change confirmation in the language of the request, with Filament’s link', function (): void {
    app()->setLocale('ar');

    $notification = new VerifyEmailChange;
    $notification->url = 'https://example.test/confirm';
    $mail = $notification->toMail(new AnonymousNotifiable);

    expect($mail->greeting)->toBe(__('account.mail.email_change.greeting'))
        ->and($mail->actionText)->toBe(__('account.mail.email_change.action'))
        ->and($mail->actionUrl)->toBe('https://example.test/confirm');
});

it('lets the current address block a pending e-mail change', function (): void {
    Notification::fake();
    $student = createUser(Role::Student);
    $currentEmail = $student->email;

    profileRequestEmailChange($student, 'amina.benaissa@univ-ghardaia.dz');

    $blockUrl = Notification::sent($student, NoticeOfEmailChangeRequest::class)->sole()->blockVerificationUrl;

    $this->get($blockUrl)->assertRedirect(EditProfile::getUrl(panel: 'student'));
    $this->get(profileEmailChangeConfirmationUrl())->assertForbidden();

    expect($student->refresh()->email)->toBe($currentEmail);
});

it('stores a new e-mail address trimmed and in lower case, as the sign-in looks it up', function (): void {
    Notification::fake();
    $student = createUser(Role::Student);

    profileRequestEmailChange($student, '  Amina.B@Univ-Ghardaia.dz ');

    Notification::assertSentOnDemand(VerifyEmailChange::class, fn (VerifyEmailChange $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'amina.b@univ-ghardaia.dz');

    $this->get(profileEmailChangeConfirmationUrl())->assertRedirect();

    expect($student->refresh()->email)->toBe('amina.b@univ-ghardaia.dz');
});

it('does not treat the current e-mail address typed with capitals as a change', function (): void {
    Notification::fake();
    $student = createUser(Role::Student, ['email' => 'amina.benaissa@univ-ghardaia.dz']);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'Amina.Benaissa@Univ-Ghardaia.dz'])
        ->assertFormFieldHidden('currentPassword')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->refresh()->email)->toBe('amina.benaissa@univ-ghardaia.dz');

    Notification::assertNothingSent();
});

it('refuses an e-mail address used by another account whatever its case', function (): void {
    $student = createUser(Role::Student);
    createUser(Role::Student, ['email' => 'karima.tiqrarine@univ-ghardaia.dz']);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'Karima.Tiqrarine@Univ-Ghardaia.dz', 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasFormErrors(['email' => 'unique']);
});

it('confirms or blocks e-mail changes in French rather than in Filament’s English text', function (string $controller, string $notification): void {
    foreach (['title', 'body'] as $line) {
        $key = "filament-panels::auth/http/controllers/{$controller}.notifications.{$notification}.{$line}";

        expect(__($key, ['email' => 'amina@univ-ghardaia.dz'], 'fr'))
            ->not->toBe(__($key, ['email' => 'amina@univ-ghardaia.dz'], 'en'))
            ->not->toBe($key);
    }
})->with([
    'address taken meanwhile' => ['email-change-verification-controller', 'unavailable'],
    'address changed' => ['email-change-verification-controller', 'verified'],
    'change blocked' => ['block-email-change-verification-controller', 'blocked'],
    'block too late' => ['block-email-change-verification-controller', 'failed'],
]);

it('saves the account and its profile together or not at all', function (): void {
    $student = createUser(Role::Student, ['name' => 'Amina Benaissa']);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);
    UserProfile::saving(function (): never {
        throw new RuntimeException('The profile could not be stored.');
    });

    expect(fn () => Livewire::test(EditProfile::class)
        ->fillForm(['name' => 'Amina Bensaid'])
        ->call('save'))
        ->toThrow(RuntimeException::class, 'The profile could not be stored.');

    expect($student->refresh()->name)->toBe('Amina Benaissa');
});

it('asks for the current password before changing the e-mail address', function (): void {
    Notification::fake();
    $student = createUser(Role::Student);
    $originalEmail = $student->email;
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'someone.else@univ-ghardaia.dz'])
        ->call('save')
        ->assertHasFormErrors(['currentPassword' => 'required']);

    expect($student->refresh()->email)->toBe($originalEmail)
        ->and($student->hasVerifiedEmail())->toBeTrue();

    Notification::assertNothingSent();
});

it('refuses an e-mail address used by another account', function (): void {
    $student = createUser(Role::Student);
    $other = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => $other->email, 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasFormErrors(['email' => 'unique']);
});

it('refuses a new e-mail address outside the allowed domains of the member institution', function (): void {
    primaryInstitution()->update(['restrict_email_domains' => true, 'email_domains' => ['univ-ghardaia.dz']]);
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['email' => 'amina@example.com', 'currentPassword' => 'password'])
        ->call('save')
        ->assertHasFormErrors(['email'])
        ->assertSeeText(__('profile.validation.email_domain', ['institution' => 'جامعة غرداية'], 'ar'));
});

it('switches the interface language, stores it in the session and reloads the page', function (): void {
    $student = createUser(Role::Student, ['locale' => Locale::Ar]);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['locale' => Locale::Fr->value])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified(__('profile.notifications.saved', [], 'fr'))
        ->assertRedirect(EditProfile::getUrl(panel: 'student'));

    expect($student->refresh()->locale)->toBe(Locale::Fr)
        ->and(session(SetLocale::SESSION_KEY))->toBe('fr');
});

it('refuses values outside the offered options', function (string $field, string $value): void {
    $student = createUser(Role::Student, ['locale' => Locale::Ar]);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm([$field => $value])
        ->call('save')
        ->assertHasFormErrors([$field]);

    expect($student->refresh()->locale)->toBe(Locale::Ar)
        ->and($student->profile?->refresh()->visibility)->toBe(ProfileVisibility::Platform);
})->with([
    'unknown language' => ['locale', 'de'],
    'unknown visibility' => ['visibility', 'everyone'],
]);

it('changes the password when the current password is given', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'Nouveau-Mot2Passe',
            'passwordConfirmation' => 'Nouveau-Mot2Passe',
            'currentPassword' => 'password',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertSet('data.password', null)
        ->assertSet('data.currentPassword', null);

    expect(Hash::check('Nouveau-Mot2Passe', (string) $student->refresh()->getAuthPassword()))->toBeTrue();
});

it('signs every mobile device out when the password changes, and only then', function (): void {
    $student = createUser(Role::Student);
    $student->createToken('Pixel', ['mobile'], now()->addDay());
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['name' => 'Amina Benali'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->tokens()->count())->toBe(1);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'Nouveau-Mot2Passe',
            'passwordConfirmation' => 'Nouveau-Mot2Passe',
            'currentPassword' => 'password',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->tokens()->count())->toBe(0);
});

it('refuses passwords that break the password rules', function (string $password): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => $password,
            'passwordConfirmation' => $password,
            'currentPassword' => 'password',
        ])
        ->call('save')
        ->assertHasFormErrors(['password']);

    expect(Hash::check('password', (string) $student->refresh()->getAuthPassword()))->toBeTrue();
})->with([
    'shorter than 10 characters' => ['Short1abc'],
    'without upper-case letters' => ['lowercase-only-1'],
    'without numbers' => ['No-Numbers-Here'],
]);

it('refuses to change the password with a wrong current password', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'password' => 'Nouveau-Mot2Passe',
            'passwordConfirmation' => 'Nouveau-Mot2Passe',
            'currentPassword' => 'not-my-password',
        ])
        ->call('save')
        ->assertHasFormErrors(['currentPassword']);

    expect(Hash::check('password', (string) $student->refresh()->getAuthPassword()))->toBeTrue();
});

it('requires the study level and the student id of students', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['level' => null, 'student_id' => ''])
        ->call('save')
        ->assertHasFormErrors(['level' => 'required', 'student_id' => 'required']);
});

it('ignores student fields sent for a teacher', function (): void {
    $teacher = createUser(Role::Teacher);
    Filament::setCurrentPanel('teacher');
    $this->actingAs($teacher);

    Livewire::test(EditProfile::class)
        ->assertFormFieldHidden('level')
        ->assertFormFieldHidden('student_id')
        ->fillForm(['level' => AcademicLevel::L1->value, 'student_id' => '202447000001', 'employee_id' => 'ENS-12345'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($teacher->profile?->refresh())
        ->level->toBeNull()
        ->student_id->toBeNull()
        ->employee_id->toBe('ENS-12345');
});

it('limits the number of skills', function (): void {
    config(['asr.registration.max_skills' => 2]);
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['skills' => ['الترجمة', 'البرمجة', 'التصوير الفوتوغرافي']])
        ->call('save')
        ->assertHasFormErrors(['skills' => 'max'])
        ->assertSeeText(__('profile.validation.skills_max', ['max' => 2], 'ar'));
});

it('saves a profile whose bio and skills use the full lengths accepted at registration and in the admin form', function (): void {
    $bio = str_repeat('ب', ProfileFields::BIO_MAX_LENGTH);
    $skill = str_repeat('م', ProfileFields::SKILL_MAX_LENGTH);
    $student = createUser(Role::Student, [], ['bio' => $bio, 'skills' => [$skill]]);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    // The member only changes the phone number: the data entered elsewhere must not block the save.
    Livewire::test(EditProfile::class)
        ->fillForm(['phone' => '0770123456'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->profile?->refresh())
        ->phone->toBe('0770123456')
        ->bio->toBe($bio)
        ->skills->toBe([$skill]);
});

it('refuses a bio or a skill longer than the shared limits', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm([
            'bio' => str_repeat('ب', ProfileFields::BIO_MAX_LENGTH + 1),
            'skills' => [str_repeat('م', ProfileFields::SKILL_MAX_LENGTH + 1)],
        ])
        ->call('save')
        ->assertHasFormErrors(['bio' => 'max', 'skills.0' => 'max']);
});

it('normalises student numbers like the registration form', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['student_id' => ' ٢٠٢١ 4700 ab-12 '])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($student->profile?->refresh()->student_id)->toBe('20214700AB-12');
});

it('refuses student numbers that the registration form refuses', function (string $studentId): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(EditProfile::class)
        ->fillForm(['student_id' => $studentId])
        ->call('save')
        ->assertHasFormErrors(['student_id' => 'regex'])
        ->assertSeeText(__('profile.validation.identifier', [], 'ar'));
})->with([
    'a single character' => ['7'],
    'other symbols' => ['2021#47'],
    'non-Latin letters' => ['٢٠٢١-أب'],
]);

it('saves a new profile photo', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $teacher = createUser(Role::Teacher);
    Filament::setCurrentPanel('teacher');
    $this->actingAs($teacher);

    Livewire::test(EditProfile::class)
        ->fillForm(['avatar' => UploadedFile::fake()->image('portrait.png', 300, 300)])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($teacher->refresh()->getFirstMedia(User::AVATAR_COLLECTION))->not->toBeNull()
        ->and($teacher->getFilamentAvatarUrl())->toContain('/storage/');
});

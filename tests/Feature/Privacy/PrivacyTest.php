<?php

use App\Enums\Role;
use App\Filament\Shared\Pages\Privacy;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * The privacy page of every panel (App\Filament\Shared\Pages\Privacy): consents, data download,
 * account deletion.
 */

it('shows the consents of the member', function (): void {
    $this->freezeTime();
    $student = createUser(Role::Student, [
        'privacy_consent_at' => now()->setDate(2026, 11, 2),
        'terms_accepted_at' => now()->setDate(2026, 11, 2),
        'consent_version' => config('asr.privacy.consent_version'),
        'locale' => 'en',
    ]);

    $this->actingAs($student)
        ->get('/student/privacy')
        ->assertOk()
        ->assertSeeText(__('privacy.heading', [], 'en'))
        ->assertSeeText(__('privacy.consents.heading', [], 'en'))
        ->assertSeeText('November 2, 2026')
        ->assertSeeText((string) config('asr.privacy.consent_version'))
        ->assertDontSeeText(__('privacy.consents.newer_version.heading', [], 'en'));
});

it('tells members who consented to an older version that a newer one exists', function (): void {
    $student = createUser(Role::Student, ['consent_version' => '2025-01', 'locale' => 'en']);

    $this->actingAs($student)
        ->get('/student/privacy')
        ->assertOk()
        ->assertSeeText(__('privacy.consents.newer_version.heading', [], 'en'));
});

it('asks members without a recorded consent to accept the documents', function (): void {
    $staff = createStaff(['privacy_consent_at' => null, 'terms_accepted_at' => null, 'consent_version' => null, 'locale' => 'en']);

    $this->actingAs($staff)
        ->get('/student/privacy')
        ->assertOk()
        ->assertSeeText(__('privacy.consents.description_missing', [], 'en'))
        ->assertDontSeeText(__('privacy.consents.description', [], 'en'))
        ->assertSeeText(__('privacy.consents.accept.action', [], 'en'));
});

it('records the consent the member gives on the privacy page', function (): void {
    $this->freezeSecond();
    $staff = createStaff(['privacy_consent_at' => null, 'terms_accepted_at' => null, 'consent_version' => null]);
    Filament::setCurrentPanel('student');
    $this->actingAs($staff);

    Livewire::test(Privacy::class)
        ->callAction('acceptConsents', data: ['privacy_consent' => false, 'terms' => true])
        ->assertHasFormErrors(['privacy_consent' => 'accepted']);

    expect($staff->refresh()->consent_version)->toBeNull();

    Livewire::test(Privacy::class)
        ->callAction('acceptConsents', data: ['privacy_consent' => true, 'terms' => true])
        ->assertHasNoFormErrors()
        ->assertNotified(__('privacy.consents.accept.done'));

    expect($staff->refresh())
        ->privacy_consent_at->toEqual(now())
        ->terms_accepted_at->toEqual(now())
        ->consent_version->toBe((string) config('asr.privacy.consent_version'))
        ->needsConsent()->toBeFalse();

    Livewire::test(Privacy::class)->assertActionHidden('acceptConsents');
});

it('asks for a new consent when the documents have a newer version', function (): void {
    $student = createUser(Role::Student, ['consent_version' => '2025-01']);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Privacy::class)
        ->assertActionVisible('acceptConsents')
        ->callAction('acceptConsents', data: ['privacy_consent' => true, 'terms' => true]);

    expect($student->refresh()->consent_version)->toBe((string) config('asr.privacy.consent_version'));
});

it('downloads the personal data of the member as a JSON file', function (): void {
    $this->travelTo(now()->setDate(2026, 11, 16));
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    $page = Livewire::test(Privacy::class)
        ->callAction('downloadData')
        ->assertFileDownloaded('asr-personal-data-2026-11-16.json', contentType: 'application/json; charset=UTF-8');

    $export = json_decode(base64_decode((string) data_get($page->effects, 'download.content')), true, flags: JSON_THROW_ON_ERROR);

    expect($export)->toHaveKeys(['meta', 'account', 'profile', 'causes', 'roles', 'consents', 'activity'])
        ->and($export['account']['email'])->toBe($student->email);
});

it('deletes the account, signs the member out and blocks the next sign-in', function (): void {
    $student = createUser(Role::Student);
    $student->createToken('mobile');
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Privacy::class)
        ->callAction('deleteAccount', data: [
            'password' => 'password',
            'confirmation' => strtoupper($student->email),
        ])
        ->assertHasNoFormErrors()
        ->assertRedirect(route('login'));

    $this->assertSoftDeleted($student);
    $this->assertGuest();
    expect(session('success'))->toBe(__('privacy.delete.done', [], 'ar'))
        ->and($student->tokens()->count())->toBe(0);

    $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password']);

    $this->assertGuest();
});

it('keeps the account when the password is wrong', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Privacy::class)
        ->callAction('deleteAccount', data: [
            'password' => 'not-my-password',
            'confirmation' => $student->email,
        ])
        ->assertHasFormErrors(['password']);

    $this->assertNotSoftDeleted($student);
    $this->assertAuthenticatedAs($student);
});

it('keeps the account when the typed e-mail address does not match', function (): void {
    $student = createUser(Role::Student);
    Filament::setCurrentPanel('student');
    $this->actingAs($student);

    Livewire::test(Privacy::class)
        ->callAction('deleteAccount', data: [
            'password' => 'password',
            'confirmation' => 'someone.else@univ-ghardaia.dz',
        ])
        ->assertHasFormErrors(['confirmation' => __('privacy.delete.modal.confirmation_mismatch', [], 'ar')]);

    $this->assertNotSoftDeleted($student);
});

it('refuses to delete the last active administrator', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    User::factory()->admin()->suspended()->create();
    Filament::setCurrentPanel('admin');
    $this->actingAs($admin);

    Livewire::test(Privacy::class)
        ->assertActionDisabled('deleteAccount')
        ->assertSeeText(__('privacy.delete.last_admin.title', [], 'ar'))
        ->callAction('deleteAccount', data: [
            'password' => 'password',
            'confirmation' => $admin->email,
        ]);

    $this->assertNotSoftDeleted($admin);
});

it('lets an administrator delete their account while another one stays active', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    User::factory()->admin()->withTwoFactor()->create();
    Filament::setCurrentPanel('admin');
    $this->actingAs($admin);

    Livewire::test(Privacy::class)
        ->assertActionEnabled('deleteAccount')
        ->callAction('deleteAccount', data: [
            'password' => 'password',
            'confirmation' => $admin->email,
        ])
        ->assertRedirect(route('login'));

    $this->assertSoftDeleted($admin);
});

it('renders the privacy page in every panel and language', function (Closure $makeMember, string $panel, string $locale): void {
    $member = $makeMember();
    $member->forceFill(['locale' => $locale])->save();

    $this->actingAs($member)
        ->get("/{$panel}/privacy")
        ->assertOk()
        ->assertSeeText(__('privacy.export.heading', [], $locale))
        ->assertSeeText(__('privacy.export.includes.notifications', [], $locale))
        ->assertSeeText(__('privacy.delete.heading', [], $locale))
        ->assertSeeText(__('privacy.rights.heading', [], $locale));
})->with([
    'admin' => [fn (): User => User::factory()->admin()->withTwoFactor()->create(), 'admin'],
    'teacher' => [fn (): User => createUser(Role::Teacher), 'teacher'],
    'student' => [fn (): User => createUser(Role::Student), 'student'],
])->with(['ar', 'fr', 'en']);

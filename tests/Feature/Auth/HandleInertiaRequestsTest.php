<?php

use App\Enums\Locale;
use App\Enums\Role;
use App\Settings\BrandingSettings;
use App\Settings\GeneralSettings;
use App\Support\Brand\IllustratedAvatars;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

/*
 * Shared Inertia props (contract §5) and the full page visit to the Filament panels.
 */

it('shares the site, locale, guest, flash and branding props', function (): void {
    $this->withHeader('Accept-Language', 'ar')
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('app.name', 'منصة المسؤولية الاجتماعية الجزائرية')
            ->where('app.short_name', 'ASR')
            ->where('app.tagline', 'تعلَّمها، عِشها، أثبِتها')
            ->where('app.locale', 'ar')
            ->where('app.direction', 'rtl')
            ->where('app.locales', [
                ['code' => 'ar', 'native_name' => 'العربية', 'direction' => 'rtl', 'url' => route('locale.switch', ['locale' => 'ar'])],
                ['code' => 'fr', 'native_name' => 'Français', 'direction' => 'ltr', 'url' => route('locale.switch', ['locale' => 'fr'])],
                ['code' => 'en', 'native_name' => 'English', 'direction' => 'ltr', 'url' => route('locale.switch', ['locale' => 'en'])],
            ])
            ->where('auth.user', null)
            ->where('flash', ['success' => null, 'error' => null, 'status' => null])
            ->where('branding.logo.src', asset('images/brand/logo.png'))
            ->where('branding.logo.webp', asset('images/brand/logo.webp'))
            ->where('branding.logo.dark', null)
            ->where('branding.colors', ['primary' => '#0E7C86', 'secondary' => '#1F6F4A', 'accent' => '#C8892B']));
});

it('shares the props in the language chosen by the visitor', function (): void {
    // An explicit French choice sends the unprefixed home to /fr (ADR P3-A).
    $this->withSession(['locale' => 'fr'])
        ->followingRedirects()
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('app.locale', 'fr')
            ->where('app.direction', 'ltr')
            ->where('app.name', 'Plateforme de la Responsabilité Sociale Algérienne')
            ->where('app.tagline', 'Apprendre, vivre, prouver'));
});

it('shares the signed-in member', function (): void {
    $student = asStudent(['name' => 'Amina Benaissa', 'name_ar' => 'أمينة بن عيسى']);

    $this->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('auth.user', [
                'uuid' => $student->uuid,
                'name' => 'Amina Benaissa',
                'name_ar' => 'أمينة بن عيسى',
                'display_name' => 'أمينة بن عيسى',
                'initials' => "أ\u{200C}ع",
                'email' => $student->email,
                'avatar_url' => IllustratedAvatars::urlFor($student),
                'role' => 'student',
                'home_url' => url('/student'),
                'email_verified' => true,
                'status' => 'active',
                'institution' => [
                    'uuid' => primaryInstitution()->uuid,
                    'name' => 'جامعة غرداية',
                    'short_name' => 'جامعة غرداية',
                ],
            ]));
});

it('shares the member institution in the current language', function (): void {
    $institution = createInstitution([
        'name' => ['ar' => 'جامعة تجريبية', 'fr' => 'Université test', 'en' => 'Test University'],
        'short_name' => ['ar' => 'ج. تجريبية', 'fr' => 'Univ. test', 'en' => 'Test Univ.'],
    ]);
    asStudent(['institution_id' => $institution->id, 'locale' => Locale::Fr]);

    $this->followingRedirects()
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('auth.user.institution', [
                'uuid' => $institution->uuid,
                'name' => 'Université test',
                'short_name' => 'Univ. test',
            ]));
});

it('shares no institution for national administrators and partners', function (Role $role): void {
    $this->actingAs(createUser($role))
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('auth.user.role', $role->value)
            ->where('auth.user.institution', null));
})->with([
    'national administrator' => [Role::Admin],
    'partner' => [Role::Partner],
]);

it('shares the flash messages of the session', function (): void {
    $this->withSession(['success' => 'تم الحفظ.', 'error' => 'تعذّر الحفظ.', 'status' => 'verification-link-sent'])
        ->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('flash', ['success' => 'تم الحفظ.', 'error' => 'تعذّر الحفظ.', 'status' => 'verification-link-sent']));
});

it('shares the custom logos and brand colours of the settings', function (): void {
    Storage::fake('public');
    GeneralSettings::fake(['logo_light_path' => 'branding/logo-light.png', 'logo_dark_path' => 'branding/logo-dark.png']);
    BrandingSettings::fake(['primary_color' => '#123456']);

    $this->get(route('home'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('branding.logo.src', Storage::disk('public')->url('branding/logo-light.png'))
            ->where('branding.logo.webp', null)
            ->where('branding.logo.dark', Storage::disk('public')->url('branding/logo-dark.png'))
            ->where('branding.colors.primary', '#123456'));
});

it('turns an Inertia visit that lands in a panel into a full page visit', function (): void {
    asStudent();

    $this->withHeaders(inertiaHeaders())
        ->get(route('dashboard'))
        ->assertStatus(409)
        ->assertHeader('X-Inertia-Location', url('/student'));
});

it('keeps redirects between Inertia pages as they are', function (): void {
    $this->withHeaders(inertiaHeaders())
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

it('renders the root view in the visitor language and direction', function (): void {
    $this->withSession(['locale' => 'fr'])
        ->get(route('home'))
        ->assertRedirect(route('fr.home'));

    $this->withSession(['locale' => 'fr'])
        ->get(route('fr.home'))
        ->assertOk()
        ->assertSee('<html lang="fr" dir="ltr">', false);
});

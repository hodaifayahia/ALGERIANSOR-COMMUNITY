<?php

use App\Enums\Locale;
use App\Http\Controllers\HomeRedirectController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PendingAccountController;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Core routes (kept as they are): `dashboard` (Fortify's home), `locale.switch`
| and `account.pending`. B2 adds the public shell: the home page (`home`, a
| minimal hero until Phase 2 builds the landing page) and the privacy and
| terms summaries linked from the registration consent (`privacy`, `terms`).
| Authentication routes come from Fortify; the panels from Filament.
|
*/

Route::get('/', function (): Response {
    $homepage = HomepageSettings::resolveSafely();
    $text = fn (string $property): string => $homepage !== null
        ? $homepage->translated($property)
        : HomepageSettings::translatedOrDefault($property);

    return Inertia::render('Home', [
        'hero' => [
            'title' => $text('hero_title'),
            'subtitle' => $text('hero_subtitle'),
            'primary_cta' => $text('hero_primary_cta'),
            'secondary_cta' => $text('hero_secondary_cta'),
        ],
    ]);
})->name('home');

Route::get('/privacy', fn (): Response => Inertia::render('legal/Privacy', [
    'consentVersion' => (string) config('asr.privacy.consent_version'),
    'purgeAfterDays' => (int) config('asr.privacy.account_purge_after_days'),
    'contactEmail' => GeneralSettings::valueOrDefault('contact_email'),
]))->name('privacy');

Route::get('/terms', fn (): Response => Inertia::render('legal/Terms', [
    'consentVersion' => (string) config('asr.privacy.consent_version'),
    'contactEmail' => GeneralSettings::valueOrDefault('contact_email'),
]))->name('terms');

Route::get('/locale/{locale}', LocaleController::class)
    ->whereIn('locale', Locale::values())
    ->name('locale.switch');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', HomeRedirectController::class)->name('dashboard');
    Route::get('/account/pending', PendingAccountController::class)->name('account.pending');
});

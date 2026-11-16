<?php

use App\Enums\Locale;
use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\HomeRedirectController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\PartnerApplicationController;
use App\Http\Controllers\PendingAccountController;
use App\Http\Controllers\SwitchInstitutionController;
use App\Http\Controllers\WithdrawPartnerApplicationController;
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
| minimal hero until Phase 3 builds the landing page) and the privacy and
| terms summaries linked from the registration consent (`privacy`, `terms`).
| Authentication routes come from Fortify; the panels from Filament.
|
| Phase 2: every public route carries `institution.public` (public pages are
| platform-wide whatever the visitor's auth state, ADR-041); the partner form,
| its withdrawal link, the partner invitation and the institution switcher.
|
*/

Route::middleware('institution.public')->group(function (): void {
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
        'partnerRejectedRetentionDays' => (int) config('asr.partners.rejected_retention_days'),
        'partnerPendingRetentionDays' => (int) config('asr.partners.pending_retention_days'),
        'partnerApprovedContactRetentionDays' => (int) config('asr.partners.approved_contact_retention_days'),
    ]))->name('privacy');

    Route::get('/terms', fn (): Response => Inertia::render('legal/Terms', [
        'consentVersion' => (string) config('asr.privacy.consent_version'),
        'contactEmail' => GeneralSettings::valueOrDefault('contact_email'),
    ]))->name('terms');

    // "Become a partner" (ADR-044): success-only rate limits are counted by the controller (D16).
    Route::get('/partners/apply', [PartnerApplicationController::class, 'create'])
        ->name('partners.apply.create');

    Route::post('/partners/apply', [PartnerApplicationController::class, 'store'])
        ->middleware('throttle:partner-application')
        ->name('partners.apply.store');

    // The confirmation form posts to the same signed URL (query string included), so `signed` checks the POST too.
    Route::middleware(['signed', 'throttle:6,1'])->group(function (): void {
        Route::get('/partners/applications/{application}/withdraw', [WithdrawPartnerApplicationController::class, 'show'])
            ->name('partners.withdraw.show');

        Route::post('/partners/applications/{application}/withdraw', [WithdrawPartnerApplicationController::class, 'store'])
            ->name('partners.withdraw.store');
    });
});

Route::get('/locale/{locale}', LocaleController::class)
    ->whereIn('locale', Locale::values())
    ->name('locale.switch');

// Single-use invitation of an approved partner (query `h`, D12).
Route::get('/invitation/{user}', AcceptInvitationController::class)
    ->middleware(['signed', 'guest', 'throttle:6,1'])
    ->name('invitation.accept');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', HomeRedirectController::class)->name('dashboard');
    Route::get('/account/pending', PendingAccountController::class)->name('account.pending');
    Route::post('/institution/switch', SwitchInstitutionController::class)->name('institution.switch');
});

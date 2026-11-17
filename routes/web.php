<?php

use App\Enums\Locale;
use App\Http\Controllers\AcceptInvitationController;
use App\Http\Controllers\Announcements\AnnouncementFileController;
use App\Http\Controllers\Certificates\CertificatePrintController;
use App\Http\Controllers\Community\CommunityFileController;
use App\Http\Controllers\Events\AttendanceExportController;
use App\Http\Controllers\Events\TicketCheckInController;
use App\Http\Controllers\Help\HelpController;
use App\Http\Controllers\Help\HelpPrintController;
use App\Http\Controllers\HomeRedirectController;
use App\Http\Controllers\Incubator\IncubatorFileController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Messaging\MessageFileController;
use App\Http\Controllers\Mobile\AssetLinksController;
use App\Http\Controllers\Mobile\NativeDeviceController;
use App\Http\Controllers\PartnerApplicationController;
use App\Http\Controllers\Partners\AgreementFileController;
use App\Http\Controllers\PendingAccountController;
use App\Http\Controllers\Projects\ProjectFileController;
use App\Http\Controllers\PublicSite\AppDownloadController;
use App\Http\Controllers\PublicSite\CertificateVerifyController;
use App\Http\Controllers\PublicSite\ContactMessageController;
use App\Http\Controllers\PublicSite\FactSheetController;
use App\Http\Controllers\PublicSite\LegalPageController;
use App\Http\Controllers\PublicSite\NewsletterController;
use App\Http\Controllers\PublicSite\OgImageController;
use App\Http\Controllers\PublicSite\PreviewController;
use App\Http\Controllers\PublicSite\PublicEventController;
use App\Http\Controllers\PublicSite\PublicIncubatorController;
use App\Http\Controllers\PublicSite\PublicNewsController;
use App\Http\Controllers\PublicSite\PublicPageController;
use App\Http\Controllers\PublicSite\PublicProjectController;
use App\Http\Controllers\PublicSite\PublicTalentController;
use App\Http\Controllers\PublicSite\RobotsController;
use App\Http\Controllers\PublicSite\SitemapController;
use App\Http\Controllers\PublicSite\TrackConversionController;
use App\Http\Controllers\SwitchInstitutionController;
use App\Http\Controllers\Talents\TalentFileController;
use App\Http\Controllers\WithdrawPartnerApplicationController;
use App\Http\Middleware\AddRobotsTag;
use App\Http\Middleware\EnsureApiAccountIsActive;
use App\Support\PublicSite\LocalizedRoutes;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Web routes
|--------------------------------------------------------------------------
|
| Core routes (kept as they are): `dashboard` (Fortify's home), `locale.switch`
| and `account.pending`. Authentication routes come from Fortify; the panels
| from Filament.
|
| Phase 2: every public route carries `institution.public` (public pages are
| platform-wide whatever the visitor's auth state, ADR-041); the partner form,
| its withdrawal link, the partner invitation and the institution switcher.
|
| Phase 3 (contract §4.1): the public site. Section-builder pages and legal
| pages are localized (Arabic unprefixed, `/fr/…`, `/en/…`, LocalizedRoutes);
| form posts, the newsletter links, the APK download, tracking, sitemap,
| robots, OG images and the admin preview are not.
|
*/

/*
 * Section-builder pages: route name => [path, page key]. The page key is the route default `page`.
 */
$publicPages = [
    'home' => ['/', 'home'],
    'about' => ['/about', 'about'],
    'app' => ['/app', 'app'],
    'for-students' => ['/for-students', 'for_students'],
    'for-teachers' => ['/for-teachers', 'for_teachers'],
    'for-partners' => ['/for-partners', 'for_partners'],
    'impact' => ['/impact', 'impact'],
    'media-kit' => ['/media-kit', 'media_kit'],
    'contact' => ['/contact', 'contact'],
];

Route::middleware('institution.public')->group(function () use ($publicPages): void {
    LocalizedRoutes::register(function () use ($publicPages): void {
        foreach ($publicPages as $name => [$path, $page]) {
            Route::get($path, PublicPageController::class)
                ->defaults('page', $page)
                ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
                ->name($name);
        }

        Route::get('/media-kit/fact-sheet', FactSheetController::class)->name('media-kit.fact-sheet');

        // Public events (Phases 5-6 contract §8.4, ADR P56-K).
        Route::get('/events', [PublicEventController::class, 'index'])
            ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
            ->name('events.index');

        // Public projects showcase and incubator winners (Phase 7 contract §8.3, ADR P7-G).
        Route::get('/projects', [PublicProjectController::class, 'index'])
            ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
            ->name('projects.index');

        Route::get('/incubator', [PublicIncubatorController::class, 'index'])
            ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
            ->name('incubator.index');

        // Outreach (Phase 8 contract §8.3): public talents, news and certificate verification (noindex, throttled).
        Route::get('/talents', [PublicTalentController::class, 'index'])
            ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
            ->name('talents.index');

        Route::get('/news', [PublicNewsController::class, 'index'])
            ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
            ->name('news.index');

        Route::get('/news/{slug}', [PublicNewsController::class, 'show'])
            ->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')
            ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
            ->name('news.show');

        Route::get('/verify', [CertificateVerifyController::class, 'form'])
            ->name('certificates.verify.form');

        Route::get('/verify/{code}', [CertificateVerifyController::class, 'show'])
            ->where('code', '[A-Za-z0-9\- ]{1,32}')
            ->middleware('throttle:certificate-verify')
            ->name('certificates.verify');

        // Help centre (Phase 11 contract §8.1, ADR-131): public guides; the printable quick-start sheet is noindex.
        Route::get('/help', [HelpController::class, 'index'])
            ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
            ->name('help.index');

        Route::get('/help/{guide}', [HelpController::class, 'show'])
            ->where('guide', '[a-z-]+')
            ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
            ->name('help.show');

        Route::get('/help/{guide}/print', HelpPrintController::class)
            ->where('guide', '[a-z-]+')
            ->middleware('throttle:30,1')
            ->name('help.print');

        foreach (['privacy', 'terms', 'cookies'] as $legal) {
            Route::get('/'.$legal, [LegalPageController::class, $legal])
                ->defaults(AddRobotsTag::INDEXABLE_DEFAULT, true)
                ->name($legal);
        }
    });

    Route::post('/contact', [ContactMessageController::class, 'store'])
        ->middleware('throttle:contact')
        ->name('contact.store');

    Route::post('/newsletter', [NewsletterController::class, 'subscribe'])
        ->middleware('throttle:newsletter')
        ->name('newsletter.subscribe');

    // Signed links of the double opt-in and one-click unsubscribe (RFC 8058, CSRF-exempt in bootstrap/app.php);
    // an unknown subscriber renders the invalid-link page for confirmation links, and the "unsubscribed" page for
    // a validly signed unsubscribe link (the address is already gone: unsubscribing is idempotent).
    $invalidNewsletterLink = fn () => NewsletterController::status('invalid')->toResponse(request());
    $alreadyUnsubscribed = fn () => NewsletterController::status('unsubscribed')->toResponse(request());

    Route::middleware('signed')->group(function () use ($invalidNewsletterLink, $alreadyUnsubscribed): void {
        Route::get('/newsletter/confirm/{subscriber}', [NewsletterController::class, 'confirm'])
            ->missing($invalidNewsletterLink)
            ->name('newsletter.confirm');

        Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'showUnsubscribe'])
            ->missing($alreadyUnsubscribed)
            ->name('newsletter.unsubscribe');

        Route::post('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'unsubscribe'])
            ->missing($alreadyUnsubscribed)
            ->name('newsletter.unsubscribe.store');
    });

    Route::get('/app/download', AppDownloadController::class)
        ->middleware('throttle:downloads')
        ->name('app.download');

    // `/_t`, not `/t`: a robots `Disallow: /t` would also block `/terms` (prefix match).
    Route::post('/_t', TrackConversionController::class)
        ->middleware('throttle:tracking')
        ->name('tracking.store');

    // Cacheable by browsers and proxies (Phase 9 contract §7.4): no session, so no cookie on these responses.
    Route::middleware('cache.headers:public;max_age=3600;etag')
        ->withoutMiddleware([
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            ShareErrorsFromSession::class,
            PreventRequestForgery::class,
        ])
        ->group(function (): void {
            Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
            Route::get('/robots.txt', RobotsController::class)->name('robots');
        });

    Route::get('/og/{locale}/{page}.png', OgImageController::class)
        ->whereIn('locale', Locale::values())
        ->where('page', '[a-z_]+')
        ->middleware('throttle:og')
        ->name('og.image');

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

// Android App Links statement (Phase 10 contract §6.3): public JSON, not localized, cacheable, no session cookie.
Route::get('/.well-known/assetlinks.json', AssetLinksController::class)
    ->middleware('cache.headers:public;max_age=3600')
    ->withoutMiddleware([
        AddQueuedCookiesToResponse::class,
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ])
    ->name('app-links');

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

    // Admin preview of a public page (signed URL built by the public pages resource, contract §4.5, §9.2).
    Route::get('/preview/{page}', PreviewController::class)
        ->middleware('signed')
        ->where('page', '[a-z_]+')
        ->name('public.preview');

    // Community post attachments (private disk), authorised per post (Phase 4 contract §8.2, ADR P4-L).
    Route::get('/community/files/{media}', CommunityFileController::class)
        ->middleware('throttle:community-files')
        ->whereUuid('media')
        ->name('community.files.show');

    // Campus (Phases 5-6 contract §8.4): private attachments, the ticket QR target and the attendance export.
    Route::get('/messages/files/{media}', MessageFileController::class)
        ->middleware('throttle:messaging-files')
        ->whereUuid('media')
        ->name('messaging.files.show');

    Route::get('/announcements/files/{media}', AnnouncementFileController::class)
        ->middleware('throttle:announcement-files')
        ->whereUuid('media')
        ->name('announcements.files.show');

    Route::get('/events/check-in/{code}', TicketCheckInController::class)
        ->middleware('throttle:120,1')
        ->where('code', '[A-Za-z0-9]{32}')
        ->name('events.check-in');

    Route::get('/events/{event}/attendance', AttendanceExportController::class)
        ->middleware('throttle:10,1')
        ->whereUuid('event')
        ->name('events.attendance');

    // Projects and incubator (Phase 7 contract §8.3): private project attachments and stage evidence files.
    Route::get('/projects/files/{media}', ProjectFileController::class)
        ->middleware('throttle:project-files')
        ->whereUuid('media')
        ->name('projects.files.show');

    Route::get('/incubator/files/{media}', IncubatorFileController::class)
        ->middleware('throttle:incubator-files')
        ->whereUuid('media')
        ->name('incubator.files.show');

    // Outreach (Phase 8 contract §8.3): talent portfolio files, signed agreement copies and the printable certificate.
    Route::get('/talents/files/{media}', TalentFileController::class)
        ->middleware('throttle:talent-files')
        ->whereUuid('media')
        ->name('talents.files.show');

    Route::get('/agreements/files/{media}', AgreementFileController::class)
        ->middleware('throttle:agreement-files')
        ->whereUuid('media')
        ->name('agreements.files.show');

    Route::get('/certificates/{certificate}/print', CertificatePrintController::class)
        ->middleware('throttle:30,1')
        ->whereUuid('certificate')
        ->name('certificates.print');

    // Android app (Phase 10 contract §6.1, ADR-126): FCM token of the WebView registered on the web session (CSRF).
    Route::middleware([EnsureApiAccountIsActive::class, 'throttle:10,1'])->group(function (): void {
        Route::post('/native/devices', [NativeDeviceController::class, 'store'])->name('native.devices.store');
        Route::delete('/native/devices/current', [NativeDeviceController::class, 'destroy'])->name('native.devices.destroy');
    });
});

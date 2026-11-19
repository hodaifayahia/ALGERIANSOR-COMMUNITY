<?php

use App\Enums\Locale;
use Database\Seeders\PublicSiteSeeder;
use Inertia\Testing\AssertableInertia;

/*
 * resources/js/layouts/PublicLayout.vue builds its links from the shared `site` prop (Phase 3 contract §4.4,
 * §10.1, §10.8). There is no browser test runner, so these tests check the server half (the localized URLs the
 * layout receives) and the component source (which prop each link reads). Header behaviour at each breakpoint is
 * covered by tests/Feature/Auth/PublicLayoutNavigationTest.php.
 */

function frontendPublicLayoutSource(): string
{
    return (string) file_get_contents(resource_path('js/layouts/PublicLayout.vue'));
}

beforeEach(function (): void {
    $this->seed(PublicSiteSeeder::class);
});

it('links the footer to the Law 18-07 section of the privacy notice in every locale', function (string $path, string $privacy): void {
    expect(frontendPublicLayoutSource())
        ->toMatch('/<Link\s+:href="`\$\{site\.urls\.privacy\}#law-18-07`"[^>]*>\s*\{\{ t\(\'footer\.data_protection\'\) \}\}/');

    $this->get($path)
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.urls.privacy', url($privacy)));
})->with([
    'Arabic' => ['/', '/privacy'],
    'French' => ['/fr', '/fr/privacy'],
    'English' => ['/en/about', '/en/privacy'],
]);

it('names the Law 18-07 link and the cookie settings in every locale', function (): void {
    foreach (Locale::cases() as $locale) {
        $footer = json_decode((string) file_get_contents(resource_path("js/i18n/locales/{$locale->value}/footer.json")), true);

        expect($footer['data_protection'])->toContain('18-07')
            ->and($footer['cookie_settings'])->toBeString()->not->toBe('');
    }
});

it('reopens the consent banner from the footer cookie settings', function (): void {
    expect(frontendPublicLayoutSource())
        ->toContain("import ConsentBanner, { openConsentSettings } from '@/components/consent/ConsentBanner.vue';")
        ->toMatch('/@click="openConsentSettings\(\)"\s*>\s*\{\{ t\(\'footer\.cookie_settings\'\) \}\}/')
        ->toContain('<ConsentBanner />');
});

it('links the legal pages through the localized site URLs', function (): void {
    $source = frontendPublicLayoutSource();

    foreach (['privacy', 'terms', 'cookies'] as $page) {
        expect($source)->toContain(":href=\"site.urls.{$page}\"");
    }

    // Phase 1 paths (lib/routes.ts) are Arabic-only: public links of the layout must come from site.urls.
    expect($source)->not->toMatch('/routes\.(home|privacy|terms|partnerApply)\b/');
});

it('renders module links only from site.module_nav', function (): void {
    $source = frontendPublicLayoutSource();

    // Header and menu panel read the modules through the "Explore" items; the footer lists them directly.
    expect($source)->toContain('const moduleNav = computed(() => site.value.module_nav);')
        ->toContain('...moduleNav.value.map((item) => ({')
        ->toContain(':items="exploreItems"')
        ->and(substr_count($source, 'v-for="item in moduleNav"'))->toBe(1);

    // No hard-coded module list: every module label is read through the key the server sent.
    foreach (['community', 'events', 'initiatives', 'projects', 'incubator', 'talents', 'academy', 'news', 'agreements', 'announcements'] as $module) {
        expect($source)->not->toContain("'{$module}'");
    }

    expect($source)->toContain('t(`nav.modules.${item.key}`)');
});

it('receives no module link while every module is off', function (): void {
    config([
        'asr.public_site.module_routes.events' => null,
        'asr.public_site.module_routes.projects' => null,
        'asr.public_site.module_routes.incubator' => null,
        'asr.public_site.module_routes.talents' => null,
        'asr.public_site.module_routes.news' => null,
    ]);

    $this->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.module_nav', []));
});

it('receives module links in the language of the page', function (): void {
    foreach (['fr', 'en'] as $locale) {
        $this->get("/{$locale}")
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.module_nav', [
                ['key' => 'events', 'url' => url("/{$locale}/events")],
                ['key' => 'projects', 'url' => url("/{$locale}/projects")],
                ['key' => 'incubator', 'url' => url("/{$locale}/incubator")],
                ['key' => 'talents', 'url' => url("/{$locale}/talents")],
                ['key' => 'news', 'url' => url("/{$locale}/news")],
            ]));
    }
});

it('has a label for every module the server can list, in every locale', function (): void {
    $modules = ['community', 'events', 'initiatives', 'projects', 'incubator', 'talents', 'academy', 'partners', 'news', 'agreements', 'announcements'];

    foreach (Locale::cases() as $locale) {
        $nav = json_decode((string) file_get_contents(resource_path("js/i18n/locales/{$locale->value}/nav.json")), true);

        expect(array_keys($nav['modules']))->toEqualCanonicalizing($modules);
    }
});

it('shows the demo ribbon only in showcase mode', function (): void {
    expect(frontendPublicLayoutSource())->toMatch('/<div\s+v-if="site\.demo"/');

    $this->get('/')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->where('site.demo', false));
});

it('shows the university by its logo once uploaded, else by its name', function (): void {
    expect(frontendPublicLayoutSource())
        ->toMatch('/<span v-if="university\.logo"[^>]*>\s*<img\s+:src="university\.logo"\s+:alt="university\.name"/')
        ->toMatch('/<span v-else>\{\{ university\.name \}\}<\/span>/');
});

it('keeps the language suggestion dismissal under the documented storage key', function (): void {
    expect(frontendPublicLayoutSource())
        ->toContain("const LANGUAGE_SUGGESTION_STORAGE_KEY = 'asr_language_suggestion_dismissed';")
        ->toMatch('/:href="suggestedLocale\.url"\s+:lang="suggestedLocale\.code"/');
});

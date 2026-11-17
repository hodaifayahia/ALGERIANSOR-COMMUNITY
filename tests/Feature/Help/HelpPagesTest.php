<?php

use App\Enums\HelpGuide;
use App\Enums\Locale;
use App\Enums\Role;
use App\Http\Middleware\AddRobotsTag;
use App\Support\Help\HelpCentre;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Public help pages (Phase 11 contract §8, §5.3, §14 p11-engine): index with search, guide pages with table of
 * contents and SEO, print sheets, shared chrome URL, sitemap, isolation and query count.
 */

/**
 * The URL prefix of a locale (`''` for Arabic).
 */
function helpPrefix(Locale $locale): string
{
    return $locale === Locale::Ar ? '' : '/'.$locale->value;
}

it('renders the index in every locale with the 16 guides, role guides first', function (Locale $locale): void {
    get(helpPrefix($locale).'/help')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('help/Index', false)
            ->has('guides', 16)
            ->where('guides.0.kind', 'role')
            ->where('guides.4.key', 'partner')
            ->where('guides.5.kind', 'topic')
            ->where('guides.0.title', __('help.guides.student.title', [], $locale->value))
            ->where('query', null)
            ->where('results', null)
            ->where('seo.canonical', url(helpPrefix($locale).'/help'))
            ->where('site.urls.help', fn (string $url): bool => str_ends_with($url, helpPrefix($locale).'/help')));
})->with([Locale::Ar, Locale::Fr, Locale::En]);

it('searches from the query string and ignores invalid queries', function (): void {
    get('/help?q='.urlencode('الشهادات'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('help/Index', false)
            ->where('query', 'الشهادات')
            ->where('results.0.key', 'recognition'));

    get('/en/help?q=a')->assertOk()->assertInertia(fn (Assert $page) => $page->where('query', 'a')->has('results', 0));
    get('/en/help?q='.str_repeat('a', 101))->assertOk()->assertInertia(fn (Assert $page) => $page->where('query', null)->where('results', null));
    get('/en/help?q[]=x')->assertOk()->assertInertia(fn (Assert $page) => $page->where('query', null)->where('results', null));
    get('/en/help?q=%20%20')->assertOk()->assertInertia(fn (Assert $page) => $page->where('query', null));
});

it('renders every guide in every locale with a unique table of contents and its own SEO', function (): void {
    foreach (Locale::cases() as $locale) {
        foreach (HelpGuide::cases() as $guide) {
            $url = helpPrefix($locale).'/help/'.$guide->slug();

            get($url)
                ->assertOk()
                ->assertInertia(function (Assert $page) use ($guide, $locale, $url): void {
                    $page->component('help/Show', false)
                        ->where('guide.key', $guide->value)
                        ->where('guide.print_url', fn (?string $print): bool => $guide->isRole() ? str_ends_with((string) $print, $url.'/print') : $print === null)
                        ->where('seo.canonical', url($url))
                        ->where('seo.alternates.1', ['hreflang' => 'fr', 'href' => url('/fr/help/'.$guide->slug())])
                        ->where('indexUrl', url(helpPrefix($locale).'/help'))
                        ->has('guide.html')
                        ->has('guide.updated_at')
                        ->where('related', fn ($related): bool => count($related) <= 4);

                    $ids = array_column($page->toArray()['props']['toc'], 'id');
                    expect($ids)->toBe(array_values(array_unique($ids)));
                });
        }
    }
});

it('answers 404 for unknown guides and missing files', function (): void {
    get('/help/courses')->assertNotFound();
    get('/fr/help/institution_admin')->assertNotFound();
    get('/en/help/Student')->assertNotFound();

    app()->instance(HelpCentre::class, (new HelpCentre)->usePath(storage_path('framework/testing/help-missing')));

    get('/help/student')->assertNotFound();
    get('/help/student/print')->assertNotFound();
});

it('serves the A4 print sheet of every role guide, noindex, with the QR code to the full guide', function (Locale $locale): void {
    foreach (HelpGuide::roleGuides() as $guide) {
        $guideUrl = url(helpPrefix($locale).'/help/'.$guide->slug());

        get(helpPrefix($locale).'/help/'.$guide->slug().'/print')
            ->assertOk()
            ->assertHeader(AddRobotsTag::HEADER, AddRobotsTag::NOINDEX)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('@page { size: A4; margin: 14mm; }', false)
            ->assertSee('<html lang="'.$locale->value.'" dir="'.$locale->direction().'">', false)
            ->assertSee('<svg', false)
            ->assertSee($guideUrl, false)
            ->assertSee('window.print()', false)
            ->assertSeeText(__('help-ui.print.title', ['guide' => __('enums.help_guide.'.$guide->value, [], $locale->value)], $locale->value))
            ->assertSee(url('/fr/help/'.$guide->slug().'/print'), false);
    }
})->with([Locale::Ar, Locale::Fr, Locale::En]);

it('has no print sheet for topic guides', function (): void {
    foreach (HelpGuide::topics() as $guide) {
        get('/help/'.$guide->slug().'/print')->assertNotFound();
    }
});

it('lists the help pages in the sitemap in every locale', function (): void {
    $xml = get('/sitemap.xml')->assertOk()->getContent();

    expect($xml)->toContain('<loc>'.url('/help').'</loc>')
        ->toContain('<loc>'.url('/fr/help/student').'</loc>')
        ->toContain('<loc>'.url('/en/help/privacy').'</loc>')
        ->not->toContain('/print</loc>');
});

it('shows the same help content whatever the institution of the visitor', function (): void {
    $memberA = createUser(Role::Student);
    $memberB = createUser(Role::Student, ['institution_id' => createInstitution()->getKey()]);

    $props = function (string $url): array {
        $captured = [];
        get($url)->assertOk()->assertInertia(function (Assert $page) use (&$captured): void {
            $captured = array_intersect_key($page->toArray()['props'], array_flip(['guides', 'guide', 'toc', 'related', 'results', 'seo']));
        });

        return $captured;
    };

    foreach (['/help', '/fr/help/student', '/help?q='.urlencode('الخصوصية')] as $url) {
        actingAs($memberA);
        $forA = $props($url);
        app('auth')->forgetGuards();
        actingAs($memberB);
        $forB = $props($url);
        app('auth')->forgetGuards();

        expect($forA)->not->toBe([])->toBe($forB);
    }

    actingAs($memberA);
    $printA = get('/help/student/print')->getContent();
    app('auth')->forgetGuards();
    actingAs($memberB);

    expect(get('/help/student/print')->getContent())->toBe($printA);
});

it('runs no more queries on the help pages than on an existing public page', function (): void {
    $count = function (string $url): int {
        get($url)->assertOk();
        DB::flushQueryLog();
        DB::enableQueryLog();
        get($url)->assertOk();
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $queries;
    };

    $baseline = $count('/privacy');

    expect($count('/help'))->toBeLessThanOrEqual($baseline)
        ->and($count('/help?q='.urlencode('الشهادات')))->toBeLessThanOrEqual($baseline)
        ->and($count('/fr/help/student'))->toBeLessThanOrEqual($baseline);
});

afterEach(function (): void {
    File::deleteDirectory(storage_path('framework/testing/help-missing'));
});

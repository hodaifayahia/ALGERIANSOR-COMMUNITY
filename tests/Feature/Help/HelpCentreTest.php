<?php

use App\Enums\HelpGuide;
use App\Enums\Locale;
use App\Support\Help\HelpCentre;
use Illuminate\Support\Facades\File;

/*
 * HelpCentre (Phase 11 contract §6.5): Markdown rendering and sanitising, heading ids and table of contents, link
 * handling, cache refresh on file change and the Arabic-normalized search.
 */

beforeEach(function (): void {
    $this->helpFixtureDir = storage_path('framework/testing/help-'.getmypid());
});

afterEach(function (): void {
    File::deleteDirectory($this->helpFixtureDir);
});

/**
 * A HelpCentre reading `$files` (path relative to the fixture root => Markdown) from a temporary directory.
 *
 * @param  array<string, string>  $files
 */
function helpCentreWithFixture(string $root, array $files): HelpCentre
{
    foreach ($files as $relative => $markdown) {
        File::ensureDirectoryExists(dirname("{$root}/{$relative}"));
        File::put("{$root}/{$relative}", $markdown);
    }

    $centre = (new HelpCentre)->usePath($root);
    app()->instance(HelpCentre::class, $centre);

    return $centre;
}

it('strips raw HTML, drops unsafe links and keeps safe Markdown', function (): void {
    $centre = helpCentreWithFixture($this->helpFixtureDir, [
        'ar/student.md' => "مقدمة **مهمة**.\n\n<script>alert('x')</script>\n\n## الخطوة الأولى\n\n[اضغط](javascript:alert(1)) <img src=x onerror=alert(1)> [صورة](data:text/html;base64,PHNjcmlwdD4=)\n\n- عنصر\n",
    ]);

    $html = $centre->document(HelpGuide::Student, Locale::Ar)['html'];

    expect($html)->not->toContain('<script')
        ->not->toContain('alert(')
        ->not->toContain('onerror')
        ->not->toContain('<img')
        ->not->toContain('javascript:')
        ->not->toContain('data:text/html')
        ->toContain('<strong>مهمة</strong>')
        ->toContain('<li>عنصر</li>')
        ->toContain('<a>اضغط</a>');
});

it('gives h2 and h3 unique ids, Arabic letters kept, and builds the table of contents', function (): void {
    $centre = helpCentreWithFixture($this->helpFixtureDir, [
        'ar/teacher.md' => "مقدمة.\n\n## الأسئلة الشائعة\n\n### كيف أبدأ؟\n\nنص.\n\n## الأسئلة الشائعة\n\n### ؟؟\n\nنص.\n",
    ]);

    $toc = $centre->toc(HelpGuide::Teacher, Locale::Ar);
    $html = $centre->document(HelpGuide::Teacher, Locale::Ar)['html'];
    $ids = array_column($toc, 'id');

    expect($toc)->toHaveCount(4)
        ->and($ids)->toBe(array_values(array_unique($ids)))
        ->and($toc[0])->toBe(['id' => 'الأسئلة-الشائعة', 'text' => 'الأسئلة الشائعة', 'level' => 2])
        ->and($toc[1]['level'])->toBe(3)
        ->and($toc[2]['id'])->toBe('الأسئلة-الشائعة-2')
        ->and($toc[3]['id'])->toBe('section-4')
        ->and($html)->toContain('<h2 id="الأسئلة-الشائعة">')
        ->and($html)->toContain('id="section-4"');
});

it('opens external links in a new tab without referrer and localizes internal links', function (): void {
    $centre = helpCentreWithFixture($this->helpFixtureDir, [
        'fr/partner.md' => "Intro.\n\n## Liens\n\n[Externe](https://example.org/page) [Aide](/help/student) [Espace](/student)\n",
    ]);

    $html = $centre->document(HelpGuide::Partner, Locale::Fr)['html'];

    expect($html)->toContain('<a href="https://example.org/page" rel="noopener noreferrer" target="_blank">Externe</a>')
        ->toContain('href="/fr/help/student"')
        ->toContain('<a href="/student">Espace</a>');
});

it('re-renders a guide when its file changes and returns its modification date', function (): void {
    $centre = helpCentreWithFixture($this->helpFixtureDir, ['en/admin.md' => "First.\n\n## One\n"]);
    $path = "{$this->helpFixtureDir}/en/admin.md";

    expect($centre->document(HelpGuide::Admin, Locale::En)['html'])->toContain('First');

    File::put($path, "Second.\n\n## Two\n");
    touch($path, time() + 10);

    $document = $centre->document(HelpGuide::Admin, Locale::En);

    expect($document['html'])->toContain('Second')
        ->and($document['text'])->toBe('second. two')
        ->and($document['updated_at'])->toBe(now()->setTimestamp(time() + 10)->utc()->toIso8601String());
});

it('throws for a missing file and for the quick-start of a topic', function (): void {
    $centre = helpCentreWithFixture($this->helpFixtureDir, []);

    expect(fn () => $centre->document(HelpGuide::Privacy, Locale::Ar))->toThrow(RuntimeException::class)
        ->and(fn () => $centre->quickStart(HelpGuide::Privacy, Locale::Ar))->toThrow(LogicException::class)
        ->and(fn () => $centre->quickStart(HelpGuide::Student, Locale::Ar))->toThrow(RuntimeException::class);
});

it('renders the quick-start sheets of every role in every locale from the shipped files', function (): void {
    $centre = app(HelpCentre::class);

    foreach (HelpGuide::roleGuides() as $role) {
        foreach (Locale::cases() as $locale) {
            expect($centre->quickStart($role, $locale))->toBeString()->not->toContain('<script');
        }
    }
});

it('normalizes Arabic for the search', function (): void {
    expect(HelpCentre::normalize('  الشَّهَادَةُ   أإآٱ ى ـــ Éte '))->toBe('الشهاده اااا ي éte');
});

it('finds guides with Arabic-normalized queries and ranks title hits first', function (): void {
    // Load the group first: addLines() on an unloaded group would mark it loaded without the file's lines.
    app('translator')->load('*', 'help', 'ar');
    app('translator')->addLines(['help.guides.recognition.keywords' => 'شهادة، شارات، نقاط'], 'ar');
    $centre = app(HelpCentre::class);

    $byPlural = array_column($centre->search('الشهادات', Locale::Ar), 'key');
    $byTashkeel = array_column($centre->search('شَهَادَة', Locale::Ar), 'key');

    expect($byPlural)->toContain('recognition')
        ->and($byPlural[0])->toBe('recognition')
        ->and($byTashkeel)->toContain('recognition');
});

it('requires every query word and finds nothing for short or empty queries', function (): void {
    $centre = app(HelpCentre::class);
    $title = __('help.guides.privacy.title', [], 'en');

    expect($centre->search(null, Locale::En))->toBe([])
        ->and($centre->search('', Locale::En))->toBe([])
        ->and($centre->search('a', Locale::En))->toBe([])
        ->and($centre->search('   x  ', Locale::En))->toBe([])
        ->and(array_column($centre->search($title, Locale::En), 'key'))->toContain('privacy')
        ->and($centre->search($title.' zzqqxxunfindable', Locale::En))->toBe([]);
});

it('returns at most the configured number of results', function (): void {
    config(['asr.help.search_max_results' => 3]);
    app('translator')->load('*', 'help', 'en');

    foreach (HelpGuide::cases() as $guide) {
        app('translator')->addLines(["help.guides.{$guide->value}.keywords" => 'commonword'], 'en');
    }

    $results = app(HelpCentre::class)->search('commonword', Locale::En);

    expect($results)->toHaveCount(3)
        ->and(array_column($results, 'key'))->toBe(['student', 'teacher', 'admin']);
});

it('lists up to four related guides sharing a role', function (): void {
    $related = app(HelpCentre::class)->related(HelpGuide::Partner, Locale::Ar);

    expect($related)->toHaveCount(4)
        ->and(array_column($related, 'key'))->not->toContain('partner');

    foreach ($related as $card) {
        expect($card['roles'])->toContain('partner');
    }
});

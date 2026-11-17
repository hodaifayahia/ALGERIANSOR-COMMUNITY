<?php

use App\Enums\HelpGuide;
use App\Enums\Locale;
use App\Http\Middleware\AddRobotsTag;
use App\Support\Help\HelpCentre;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

it('registers the localized help routes in the public group', function (): void {
    foreach (['help.index', 'fr.help.index', 'en.help.index', 'help.show', 'fr.help.show', 'help.print', 'en.help.print'] as $name) {
        expect(Route::has($name))->toBeTrue("route [{$name}] is missing");
    }

    expect(route('help.index'))->toEndWith('/help')
        ->and(route('fr.help.index'))->toEndWith('/fr/help')
        ->and(route('en.help.show', ['guide' => 'student']))->toEndWith('/en/help/student')
        ->and(route('help.print', ['guide' => 'institution-admin']))->toEndWith('/help/institution-admin/print');

    $index = Route::getRoutes()->getByName('help.index');
    $show = Route::getRoutes()->getByName('help.show');
    $print = Route::getRoutes()->getByName('help.print');

    expect($index->gatherMiddleware())->toContain('institution.public')
        ->and($index->defaults[AddRobotsTag::INDEXABLE_DEFAULT] ?? false)->toBeTrue()
        ->and($show->defaults[AddRobotsTag::INDEXABLE_DEFAULT] ?? false)->toBeTrue()
        ->and($show->wheres['guide'])->toBe('[a-z-]+')
        ->and($print->gatherMiddleware())->toContain('institution.public', 'throttle:30,1')
        ->and($print->defaults)->not->toHaveKey(AddRobotsTag::INDEXABLE_DEFAULT);
});

it('serves the stub pages and answers 404 for unknown guides and topic print sheets', function (): void {
    get('/help')->assertOk()->assertInertia(fn (Assert $page) => $page->component('help/Index', false)->has('guides', 16));
    get('/fr/help/student')->assertOk()->assertInertia(fn (Assert $page) => $page->component('help/Show', false)->where('guide.key', 'student'));
    get('/fr/help/student/print')->assertOk()->assertHeader(AddRobotsTag::HEADER, AddRobotsTag::NOINDEX);

    get('/fr/help/courses')->assertNotFound();
    get('/fr/help/institution_admin')->assertNotFound();
    get('/fr/help/privacy/print')->assertNotFound();
});

it('builds the guide cards from the enum and the translations, role guides first', function (): void {
    $guides = app(HelpCentre::class)->guides(Locale::Fr);

    expect($guides)->toHaveCount(16)
        ->and(array_column($guides, 'key'))->toBe(array_map(fn (HelpGuide $guide): string => $guide->value, [...HelpGuide::roleGuides(), ...HelpGuide::topics()]))
        ->and($guides[0])->toMatchArray(['kind' => 'role', 'slug' => 'student', 'title' => __('help.guides.student.title', [], 'fr'), 'roles' => ['student']])
        ->and($guides[0]['url'])->toEndWith('/fr/help/student')
        ->and($guides[0]['print_url'])->toEndWith('/fr/help/student/print')
        ->and($guides[5])->toMatchArray(['kind' => 'topic', 'slug' => 'getting-started', 'print_url' => null]);
});

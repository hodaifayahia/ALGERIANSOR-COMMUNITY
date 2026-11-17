<?php

use App\Enums\Role;
use App\Enums\SearchType;
use App\Filament\Admin\Resources\Roles\RoleResource;
use App\Filament\Shared\Pages\Search\GlobalSearchPage;
use App\Filament\Support\AsrGlobalSearchProvider;
use App\Models\Post;
use App\Models\Space;
use App\Support\Search\GlobalSearch;
use App\Support\Search\SearchHit;
use App\Support\Search\SearchTerm;
use Filament\GlobalSearch\GlobalSearchResult;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Feature\Quality\Search\Support\SearchProbe;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\get;

/*
 * Phase 9 search engine, page and topbar (contract §6.1, §8.1, §13 p9-search): literal wildcards, term bounds without
 * queries, preview totals, pagination, constant query count, the search page, the topbar provider and the role
 * resource's global search.
 */

function searchTerm(string $raw): SearchTerm
{
    return SearchTerm::from($raw) ?? throw new LogicException("Invalid term [{$raw}].");
}

it('matches LIKE wildcards literally', function (): void {
    $world = QualityWorld::create();
    $spaces = Space::factory()->forInstitution($world->a)->ownedBy($world->teacher['a'])->open();
    $percent = $spaces->create(['name' => 'نسبة 100% مضمونة']);
    $spaces->create(['name' => 'نسبة 1000 مضمونة']);
    $underscore = $spaces->create(['name' => 'رمز x_y']);
    $spaces->create(['name' => 'رمز xzy']);
    $backslash = $spaces->create(['name' => 'مسار a\\b']);
    $spaces->create(['name' => 'مسار ab']);
    SearchProbe::signIn($world->outsiderA, 'student');

    expect(SearchProbe::ids($world->outsiderA, 'student', SearchType::Spaces, '100%'))->toBe([$percent->id])
        ->and(SearchProbe::ids($world->outsiderA, 'student', SearchType::Spaces, 'x_y'))->toBe([$underscore->id])
        ->and(SearchProbe::ids($world->outsiderA, 'student', SearchType::Spaces, 'a\\b'))->toBe([$backslash->id])
        ->and(SearchProbe::ids($world->outsiderA, 'student', SearchType::Spaces, '%%'))->toBe([]);
});

it('runs no query for a term that is too short or too long', function (string $raw): void {
    $world = QualityWorld::create();
    SearchProbe::signIn($world->member['a'], 'student');

    DB::flushQueryLog();
    DB::enableQueryLog();
    $results = (new AsrGlobalSearchProvider)->getResults($raw);
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    expect($results)->toBeNull()
        ->and($queries)->toBe([])
        ->and(SearchTerm::from($raw))->toBeNull();
})->with(['one character' => 'ز', 'blank' => '   ', 'too long' => str_repeat('زيت', 34)]);

it('previews five hits per type with the total and paginates twenty per page', function (): void {
    $world = QualityWorld::create();
    Space::factory()->count(21)->forInstitution($world->a)->ownedBy($world->teacher['a'])->open()
        ->sequence(fn ($sequence): array => ['name' => 'مكرر رقم '.$sequence->index])
        ->create();
    SearchProbe::signIn($world->outsiderA, 'student');
    $search = app(GlobalSearch::class);

    $preview = $search->preview($world->outsiderA, 'student', searchTerm('مكرر'));

    expect(array_keys($preview))->toBe(['spaces'])
        ->and($preview['spaces']['total'])->toBe(21)
        ->and($preview['spaces']['hits'])->toHaveCount(5)
        ->and($preview['spaces']['hits'][0])->toBeInstanceOf(SearchHit::class);

    $first = $search->paginate($world->outsiderA, 'student', SearchType::Spaces, searchTerm('مكرر'));
    $second = $search->paginate($world->outsiderA, 'student', SearchType::Spaces, searchTerm('مكرر'), 2);

    expect($first->total())->toBe(21)
        ->and($first->items())->toHaveCount(20)
        ->and($first->lastPage())->toBe(2)
        ->and($second->items())->toHaveCount(1)
        ->and($second->items()[0]->title)->toBe('مكرر رقم 0')
        ->and($first->items()[0]->title)->toBe('مكرر رقم 20');

    $whole = $search->preview($world->outsiderA, 'student', searchTerm(QualityWorld::TERM));

    expect($whole['spaces']['total'])->toBe(1)
        ->and($whole['news']['total'])->toBe(1)
        ->and(array_keys($whole))->not->toContain('projects');
});

it('runs a bounded number of queries whatever the number of hits', function (): void {
    $world = QualityWorld::create();
    $search = app(GlobalSearch::class);
    SearchProbe::signIn($world->member['a'], 'student');
    $search->preview($world->member['a'], 'student', searchTerm(QualityWorld::TERM));

    $count = function () use ($search, $world): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $search->preview($world->member['a'], 'student', searchTerm(QualityWorld::TERM));
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $addPosts = fn (int $count) => Post::factory()->count($count)->create([
        'space_id' => $world->openSpace['a']->id,
        'user_id' => $world->member['a']->id,
        'title' => 'إضافي '.QualityWorld::TERM,
    ]);

    $addPosts(5);
    $before = $count();
    $addPosts(15);

    expect($count())->toBe($before)
        ->and($before)->toBeLessThanOrEqual(30);
});

it('links every hit to a page the member can open', function (string $viewer, string $panel): void {
    $world = QualityWorld::create();
    $user = match ($viewer) {
        'member' => $world->member['a'],
        'teacher' => $world->teacher['a'],
        'admin' => $world->admin['a'],
        'national' => $world->national,
        'partner' => $world->partner,
    };
    $world->talent['a']->forceFill(['visibility' => 'partners'])->save();
    SearchProbe::signIn($user, $panel);

    $preview = app(GlobalSearch::class)->preview($user, $panel, searchTerm(QualityWorld::TERM));

    expect($preview)->not->toBeEmpty();

    foreach ($preview as $type => $group) {
        foreach ($group['hits'] as $hit) {
            get($hit->url)->assertOk();
        }
    }
})->with([
    'student' => ['member', 'student'],
    'teacher' => ['teacher', 'teacher'],
    'institution admin' => ['admin', 'admin'],
    'national admin' => ['national', 'admin'],
    'partner' => ['partner', 'partner'],
]);

it('renders the grouped preview, a single type and the empty and too-short states', function (): void {
    $world = QualityWorld::create();
    SearchProbe::signIn($world->member['a'], 'student');

    Livewire::withQueryParams(['q' => QualityWorld::TERM])
        ->test(GlobalSearchPage::class)
        ->assertOk()
        ->assertSee($world->openSpace['a']->name)
        ->assertSee($world->event['a']->title)
        ->assertDontSee($world->openSpace['b']->name)
        ->assertDontSee($world->draftEvent['a']->title)
        ->assertSee(trans_choice('search.count', 2, ['count' => 2]))
        ->call('selectType', 'events')
        ->assertSet('type', 'events')
        ->assertSee($world->event['a']->title)
        ->assertDontSee($world->openSpace['a']->name)
        ->assertSee(__('search.back'))
        ->call('selectType', 'unknown')
        ->assertSet('type', null)
        ->set('q', 'ز')
        ->assertSee(__('search.too_short', ['min' => 2]))
        ->set('q', 'لا شيء يطابق هذا')
        ->assertSee(__('search.empty'));

    Livewire::withQueryParams(['q' => QualityWorld::TERM, 'type' => 'spaces', 'page' => -3])
        ->test(GlobalSearchPage::class)
        ->assertSet('type', 'spaces')
        ->assertSet('page', 1);

    SearchProbe::signIn($world->partner, 'partner');

    Livewire::withQueryParams(['q' => QualityWorld::TERM, 'type' => 'events'])
        ->test(GlobalSearchPage::class)
        ->assertSet('type', null)
        ->assertSee($world->publishedNews->getTranslation('title', 'ar'))
        ->assertDontSee($world->event['a']->title);
});

it('denies the search page to members with no available type', function (): void {
    $world = QualityWorld::create();

    foreach (['community', 'events', 'initiatives', 'projects', 'news', 'talents', 'announcements'] as $feature) {
        QualityWorld::moduleOff($feature);
    }

    SearchProbe::signIn($world->member['a'], 'student');

    get(GlobalSearchPage::getUrl(panel: 'student'))->assertForbidden();
});

it('adds the search types to the topbar results', function (): void {
    $world = QualityWorld::create();
    SearchProbe::signIn($world->member['a'], 'student');

    $categories = (new AsrGlobalSearchProvider)->getResults(QualityWorld::TERM)?->getCategories();

    expect($categories)->not->toBeNull()
        ->and($categories?->keys()->all())->toContain(SearchType::Spaces->getLabel(), SearchType::News->getLabel(), SearchType::Events->getLabel());

    $spaces = $categories?->get(SearchType::Spaces->getLabel());

    expect($spaces)->toHaveCount(2)
        ->and($spaces[0])->toBeInstanceOf(GlobalSearchResult::class)
        ->and($spaces[0]->details)->toBe([__('search.type') => SearchType::Spaces->getLabel()]);

    Space::factory()->count(5)->forInstitution($world->a)->ownedBy($world->teacher['a'])->open()->create(['name' => 'نادي '.QualityWorld::TERM]);

    expect((new AsrGlobalSearchProvider)->getResults(QualityWorld::TERM)?->getCategories()->get(SearchType::Spaces->getLabel()))->toHaveCount(3);
});

it('finds roles by their translated label in the admin topbar', function (): void {
    $world = QualityWorld::create();
    SearchProbe::signIn($world->national, 'admin');
    app()->setLocale('ar');

    $byLabel = RoleResource::getGlobalSearchResults((string) Role::Teacher->getLabel());
    $byName = RoleResource::getGlobalSearchResults('institution_admin');

    expect($byLabel->map(fn (GlobalSearchResult $result): string => (string) $result->title)->all())->toContain(Role::Teacher->getLabel())
        ->and($byName->map(fn (GlobalSearchResult $result): string => (string) $result->title)->all())->toContain(Role::InstitutionAdmin->getLabel())
        ->and(RoleResource::canGloballySearch())->toBeTrue();

    $categories = (new AsrGlobalSearchProvider)->getResults((string) Role::Teacher->getLabel())?->getCategories();

    expect($categories?->get(RoleResource::getPluralModelLabel()))->not->toBeEmpty();
});

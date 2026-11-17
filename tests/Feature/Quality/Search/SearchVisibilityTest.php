<?php

use App\Enums\AnnouncementAudience;
use App\Enums\SearchType;
use App\Models\Announcement;
use App\Models\User;
use App\Support\Search\GlobalSearch;
use App\Support\Search\SearchTerm;
use Tests\Feature\Quality\Search\Support\SearchProbe;
use Tests\Feature\Quality\Support\QualityWorld;

/*
 * Phase 9 search visibility (contract §6.1, §13 p9-search, ADR P9-B/C): for every type and every kind of viewer, the
 * search returns exactly what the module shows them in that panel, and every record passes the policy.
 */

/**
 * Expected ids per type value for one viewer (null: the type is not offered).
 *
 * @return array<string, list<int>|null>
 */
function expectedSearch(QualityWorld $world, string $viewer): array
{
    $ids = fn (array $records): array => SearchProbe::sorted($records);
    $institution = fn (string $key, bool $member, bool $staff): array => [
        'spaces' => $ids($member ? [$world->openSpace[$key], $world->inviteSpace[$key]] : [$world->openSpace[$key]]),
        'posts' => $ids($member ? [$world->openPost[$key], $world->invitePost[$key]] : [$world->openPost[$key]]),
        'events' => $ids($staff ? [$world->event[$key], $world->draftEvent[$key]] : [$world->event[$key]]),
        'initiatives' => $ids([$world->initiative[$key]]),
        'talents' => $ids([$world->talent[$key]]),
        'announcements' => $ids([$world->announcement[$key]]),
    ];
    $admin = fn (string ...$keys): array => [
        'spaces' => $ids(array_merge(...array_map(fn (string $key): array => [$world->openSpace[$key], $world->inviteSpace[$key]], $keys))),
        'posts' => $ids(array_merge(...array_map(fn (string $key): array => [$world->openPost[$key], $world->invitePost[$key]], $keys))),
        'events' => $ids(array_merge(...array_map(fn (string $key): array => [$world->event[$key], $world->draftEvent[$key]], $keys))),
        'initiatives' => $ids(array_map(fn (string $key) => $world->initiative[$key], $keys)),
        'projects' => $ids(array_merge(...array_map(fn (string $key): array => [$world->project[$key], $world->publicProject[$key]], $keys))),
        'talents' => $ids(array_map(fn (string $key) => $world->talent[$key], $keys)),
        'announcements' => $ids(array_map(fn (string $key) => $world->announcement[$key], $keys)),
    ];
    $allNews = $ids([$world->publishedNews, $world->draftNews]);
    $publishedNews = $ids([$world->publishedNews]);

    return match ($viewer) {
        'memberA' => [...$institution('a', true, false), 'projects' => $ids([$world->project['a']]), 'news' => $publishedNews],
        'memberB' => [...$institution('b', true, false), 'projects' => $ids([$world->project['b']]), 'news' => $publishedNews],
        'outsiderA', 'mediaCellStudent' => [...$institution('a', false, false), 'projects' => [], 'news' => $publishedNews],
        'teacherA' => [...$institution('a', true, true), 'projects' => [], 'news' => $publishedNews],
        'adminA' => [...$admin('a'), 'news' => null],
        'nationalA' => [...$admin('a'), 'news' => $allNews],
        'national' => [...$admin('a', 'b'), 'news' => $allNews],
        'partner' => ['spaces' => null, 'posts' => null, 'events' => null, 'initiatives' => null, 'projects' => null, 'news' => $publishedNews, 'talents' => [], 'announcements' => null],
        'mediaCell' => ['spaces' => null, 'posts' => null, 'events' => null, 'initiatives' => null, 'projects' => null, 'news' => $allNews, 'talents' => null, 'announcements' => null],
    };
}

/**
 * @return array{0: User, 1: string, 2: string|null}
 */
function searchViewer(QualityWorld $world, string $viewer): array
{
    return match ($viewer) {
        'memberA' => [$world->member['a'], 'student', null],
        'memberB' => [$world->member['b'], 'student', null],
        'outsiderA' => [$world->outsiderA, 'student', null],
        'mediaCellStudent' => [$world->mediaCell, 'student', null],
        'teacherA' => [$world->teacher['a'], 'teacher', null],
        'adminA' => [$world->admin['a'], 'admin', null],
        'nationalA' => [$world->national, 'admin', 'a'],
        'national' => [$world->national, 'admin', null],
        'partner' => [$world->partner, 'partner', null],
        'mediaCell' => [$world->mediaCell, 'admin', null],
    };
}

it('returns exactly the policy-visible records of every type to each viewer', function (string $viewer): void {
    $world = QualityWorld::create();
    [$user, $panel, $view] = searchViewer($world, $viewer);
    SearchProbe::signIn($user, $panel, $view === null ? null : $world->{$view});

    $actual = [];

    foreach (SearchType::cases() as $type) {
        $actual[$type->value] = SearchProbe::ids($user, $panel, $type);

        if ($actual[$type->value] !== null) {
            expect(SearchProbe::everyRecordIsViewable($user, $panel, $type))->toBeTrue("{$viewer}: {$type->value} hit not viewable");
        }
    }

    $expected = expectedSearch($world, $viewer);
    ksort($expected);
    ksort($actual);

    expect($actual)->toBe($expected)
        ->and(app(GlobalSearch::class)->availableTypes($user, $panel))
        ->toBe(array_values(array_filter(SearchType::cases(), fn (SearchType $type): bool => $expected[$type->value] !== null)));
})->with(['memberA', 'memberB', 'outsiderA', 'mediaCellStudent', 'teacherA', 'adminA', 'nationalA', 'national', 'partner', 'mediaCell']);

it('never returns hidden or trashed posts to members who may not see them', function (): void {
    $world = QualityWorld::create();
    SearchProbe::signIn($world->outsiderA, 'student');

    expect(SearchProbe::ids($world->outsiderA, 'student', SearchType::Posts))->toBe([$world->openPost['a']->id]);

    $world->openPost['a']->forceFill(['hidden_at' => now(), 'hidden_by' => $world->teacher['a']->id])->save();

    expect(SearchProbe::ids($world->outsiderA, 'student', SearchType::Posts))->toBe([])
        ->and(SearchProbe::ids($world->member['a'], 'student', SearchType::Posts))->toContain($world->openPost['a']->id);

    $world->invitePost['a']->delete();

    expect(SearchProbe::ids($world->member['a'], 'student', SearchType::Posts))->not->toContain($world->invitePost['a']->id);
});

it('never returns private or hidden talent profiles nor announcements for another audience', function (): void {
    $world = QualityWorld::create();
    $world->talent['a']->forceFill(['visibility' => 'private'])->save();
    $teachersOnly = Announcement::factory()->forInstitution($world->a)->create([
        'title' => 'للأساتذة '.QualityWorld::TERM,
        'audience' => AnnouncementAudience::Role,
        'audience_roles' => ['teacher'],
    ]);

    SearchProbe::signIn($world->outsiderA, 'student');

    expect(SearchProbe::ids($world->outsiderA, 'student', SearchType::Talents))->toBe([])
        ->and(SearchProbe::ids($world->member['a'], 'student', SearchType::Talents))->toBe([$world->talent['a']->id])
        ->and(SearchProbe::ids($world->outsiderA, 'student', SearchType::Announcements))->not->toContain($teachersOnly->id);

    SearchProbe::signIn($world->teacher['a'], 'teacher');

    expect(SearchProbe::ids($world->teacher['a'], 'teacher', SearchType::Announcements))->toContain($teachersOnly->id);

    $world->talent['a']->forceFill(['visibility' => 'institution', 'hidden_at' => now()])->save();
    SearchProbe::signIn($world->outsiderA, 'student');

    expect(SearchProbe::ids($world->outsiderA, 'student', SearchType::Talents))->toBe([]);
});

it('lets partners find profiles opened to partners in every institution', function (): void {
    $world = QualityWorld::create();
    $world->talent['b']->forceFill(['visibility' => 'partners'])->save();
    SearchProbe::signIn($world->partner, 'partner');

    expect(SearchProbe::ids($world->partner, 'partner', SearchType::Talents))->toBe([$world->talent['b']->id])
        ->and(SearchProbe::everyRecordIsViewable($world->partner, 'partner', SearchType::Talents))->toBeTrue();
});

it('drops the type of a module whose feature flag is off', function (string $feature, array $types): void {
    $world = QualityWorld::create();
    QualityWorld::moduleOff($feature);
    SearchProbe::signIn($world->member['a'], 'student');

    $available = app(GlobalSearch::class)->availableTypes($world->member['a'], 'student');

    foreach ($types as $type) {
        expect($available)->not->toContain($type);
    }

    expect($available)->not->toBeEmpty();

    SearchProbe::signIn($world->national, 'admin');

    foreach ($types as $type) {
        expect(app(GlobalSearch::class)->availableTypes($world->national, 'admin'))->not->toContain($type);
    }
})->with([
    'community' => ['community', [SearchType::Spaces, SearchType::Posts]],
    'events' => ['events', [SearchType::Events]],
    'initiatives' => ['initiatives', [SearchType::Initiatives]],
    'projects' => ['projects', [SearchType::Projects]],
    'news' => ['news', [SearchType::News]],
    'talents' => ['talents', [SearchType::Talents]],
    'announcements' => ['announcements', [SearchType::Announcements]],
]);

it('matches French and Arabic terms and falls back to Arabic titles with their language', function (): void {
    $world = QualityWorld::create();
    SearchProbe::signIn($world->member['a'], 'student');
    $search = app(GlobalSearch::class);

    app()->setLocale('fr');
    $french = $search->paginate($world->member['a'], 'student', SearchType::News, SearchTerm::from('olives') ?? throw new LogicException);

    expect($french->total())->toBe(1)
        ->and($french->items()[0]->title)->toBe('Saison des olives N')
        ->and($french->items()[0]->titleLang)->toBeNull();

    app()->setLocale('en');
    $arabic = $search->paginate($world->member['a'], 'student', SearchType::News, SearchTerm::from(QualityWorld::TERM) ?? throw new LogicException);

    expect($arabic->total())->toBe(1)
        ->and($arabic->items()[0]->title)->toContain(QualityWorld::TERM)
        ->and($arabic->items()[0]->titleLang)->toBe('ar')
        ->and($arabic->items()[0]->url)->toEndWith('/en/news/zaytoun-news');
});

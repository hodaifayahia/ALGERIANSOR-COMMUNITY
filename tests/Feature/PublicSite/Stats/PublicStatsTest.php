<?php

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\PublicChart;
use App\Enums\PublicMetric;
use App\Enums\Role;
use App\Jobs\RefreshPublicStats;
use App\Models\AppRelease;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Stats\CachedPublicStats;
use App\Support\PublicSite\Stats\MetricProvider;
use App\Support\PublicSite\Stats\Providers\MemberStatistics;
use App\Support\PublicSite\Stats\Providers\ShowcaseStatistics;
use App\Support\PublicSite\Stats\PublicStats;
use App\Support\PublicSite\Stats\StatsSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/*
 * Public statistics (contract §6): live definitions, showcase fallback, cache + lock, the refresh job and its
 * schedule, and rule R1 (a cold cache filled by any signed-in member stores the guest's platform-wide numbers).
 */

final class FixedVerifiedHours implements MetricProvider
{
    public function value(): ?int
    {
        return 4242;
    }
}

/**
 * A fresh snapshot (the scoped service is rebuilt and the cache emptied).
 */
function freshStats(): StatsSnapshot
{
    Cache::forget(CachedPublicStats::CACHE_KEY);
    app()->forgetScopedInstances();

    return app(PublicStats::class)->snapshot();
}

/**
 * Members of every kind plus accounts that must not count.
 */
function seedPopulation(): void
{
    createUser(Role::Student);
    createUser(Role::Student);
    createUser(Role::Teacher);
    createStaff();
    User::factory()->alumni()->create();

    // Not members: a partner (no profile), an institution admin without member profile, unverified, suspended, deleted.
    createUser(Role::Partner);
    createUser(Role::InstitutionAdmin)->profile()->delete();
    User::factory()->student()->unverified()->create();
    User::factory()->student()->suspended()->create();
    createUser(Role::Student)->delete();

    Organization::factory()->public()->count(2)->create();
    Organization::factory()->create(['is_public' => false]);
    Organization::factory()->inactive()->create(['is_public' => true]);
}

it('counts members, member types and public partners with the live definitions', function (): void {
    seedPopulation();

    $snapshot = freshStats();

    expect($snapshot->metric(PublicMetric::Members))->toBe(5)
        ->and($snapshot->metricSource(PublicMetric::Members))->toBe('live')
        ->and($snapshot->metric(PublicMetric::Students))->toBe(2)
        ->and($snapshot->metric(PublicMetric::Teachers))->toBe(1)
        ->and($snapshot->metric(PublicMetric::Staff))->toBe(1)
        ->and($snapshot->metric(PublicMetric::Partners))->toBe(2)
        ->and($snapshot->metric(PublicMetric::Partners))->toBe(Organization::query()->public()->count());
});

it('sums app downloads and leaves later-phase metrics unavailable outside the showcase', function (): void {
    AppRelease::factory()->published()->create(['download_count' => 12]);
    AppRelease::factory()->create(['download_count' => 3, 'version_code' => 999]);

    $snapshot = freshStats();

    expect($snapshot->metric(PublicMetric::AppDownloads))->toBe(15)
        ->and($snapshot->metric(PublicMetric::VerifiedHours))->toBeNull()
        ->and($snapshot->metricSource(PublicMetric::VerifiedHours))->toBe('unavailable')
        ->and($snapshot->metricSource(PublicMetric::ProjectsIncubated))->toBe('unavailable')
        ->and($snapshot->chart(PublicChart::HoursPerMonth)['source'])->toBe('unavailable');
});

it('uses the showcase datasets in the demo environments', function (string $environment): void {
    app()->detectEnvironment(fn (): string => $environment);

    $initiatives = json_decode((string) file_get_contents(database_path('data/showcase/initiatives.json')), true)['items'];
    $projects = json_decode((string) file_get_contents(database_path('data/showcase/projects.json')), true)['items'];
    $partners = json_decode((string) file_get_contents(database_path('data/showcase/partners.json')), true)['items'];

    $snapshot = freshStats();

    expect($snapshot->metric(PublicMetric::VerifiedHours))->toBe(array_sum(array_column($initiatives, 'verified_hours')))
        ->and($snapshot->metricSource(PublicMetric::VerifiedHours))->toBe('showcase')
        ->and($snapshot->metric(PublicMetric::Beneficiaries))->toBe(array_sum(array_column($initiatives, 'beneficiaries')))
        ->and($snapshot->metric(PublicMetric::InitiativesCompleted))->toBe(count(array_filter($initiatives, fn (array $i): bool => $i['status'] === 'completed')))
        ->and($snapshot->metric(PublicMetric::ProjectsIncubated))->toBe(count($projects))
        ->and($snapshot->metric(PublicMetric::Partners))->toBe(count($partners))
        ->and($snapshot->metricSource(PublicMetric::Partners))->toBe('showcase')
        ->and($snapshot->metricSource(PublicMetric::Members))->toBe('live');

    $hours = $snapshot->chart(PublicChart::HoursPerMonth);
    $sdg = $snapshot->chart(PublicChart::InitiativesPerSdg);

    expect($hours['source'])->toBe('showcase')
        ->and($hours['series'])->toHaveCount(12)
        ->and($sdg['source'])->toBe('showcase')
        ->and($sdg['series'])->not->toBeEmpty()
        ->and($sdg['series'][0]['key'])->toStartWith('sdg-');
})->with(['local', 'demo']);

it('prefers live partners over the showcase count when public partners exist', function (): void {
    app()->detectEnvironment(fn (): string => 'demo');
    Organization::factory()->public()->create();

    $snapshot = freshStats();

    expect($snapshot->metric(PublicMetric::Partners))->toBe(1)
        ->and($snapshot->metricSource(PublicMetric::Partners))->toBe('live');
});

it('charts members of the primary institution by faculty with localized labels', function (): void {
    $faculty = Faculty::factory()->create([
        'code' => 'FTEST',
        'short_name' => ['ar' => 'كلية الاختبار', 'fr' => 'Faculté test', 'en' => 'Test faculty'],
        'sort_order' => 0,
    ]);
    createUser(Role::Student, [], ['faculty_id' => $faculty->id]);
    createUser(Role::Teacher, [], ['faculty_id' => $faculty->id]);

    $otherInstitution = createInstitution();
    $foreignFaculty = Faculty::factory()->forInstitution($otherInstitution)->create(['code' => 'FOTHER']);
    createUser(Role::Student, ['institution_id' => $otherInstitution->id], ['faculty_id' => $foreignFaculty->id]);

    Cache::forget(CachedPublicStats::CACHE_KEY);
    app()->forgetScopedInstances();
    app()->setLocale('fr');
    $chart = app(PublicStats::class)->snapshot()->chart(PublicChart::MembersByFaculty);

    expect($chart['source'])->toBe('live')
        ->and(collect($chart['series'])->firstWhere('key', 'FTEST'))->toBe(['key' => 'FTEST', 'label' => 'Faculté test', 'value' => 2])
        ->and(collect($chart['series'])->pluck('key'))->not->toContain('FOTHER');

    app()->setLocale('ar');

    expect(collect(app(PublicStats::class)->snapshot()->chart(PublicChart::MembersByFaculty)['series'])->firstWhere('key', 'FTEST')['label'])
        ->toBe('كلية الاختبار');
});

it('serves the cached snapshot until it is refreshed', function (): void {
    createUser(Role::Student);
    $first = freshStats();

    createUser(Role::Student);
    $cached = app(PublicStats::class)->snapshot();
    $refreshed = app(PublicStats::class)->refresh();

    expect(Cache::get(CachedPublicStats::CACHE_KEY))->toBeArray()->toHaveKeys(['ar', 'fr', 'en'])
        ->and($cached->metric(PublicMetric::Members))->toBe($first->metric(PublicMetric::Members))
        ->and($refreshed->metric(PublicMetric::Members))->toBe($first->metric(PublicMetric::Members) + 1)
        ->and(app(PublicStats::class)->snapshot()->metric(PublicMetric::Members))->toBe($refreshed->metric(PublicMetric::Members));
});

it('reads the stored snapshot back from a serializing store that refuses PHP objects', function (): void {
    // The database and Redis stores unserialize with `cache.serializable_classes` (false): the array store does the same
    // once it serializes values, so a snapshot cached as objects would never be read back.
    config(['cache.serializable_classes' => false, 'cache.stores.array.serialize' => true]);
    Cache::forgetDriver('array');
    createUser(Role::Student);

    $first = freshStats();
    $raw = Cache::get(CachedPublicStats::CACHE_KEY);

    DB::enableQueryLog();
    DB::flushQueryLog();
    app()->setLocale('fr');
    $cached = app(PublicStats::class)->snapshot();

    expect(DB::getQueryLog())->toBe([])
        ->and($raw)->toBeArray()->toHaveKeys(['ar', 'fr', 'en'])
        ->and($raw['ar'])->toBeArray()->toHaveKeys(['metrics', 'charts', 'generated_at'])
        ->and($cached->toArray('fr'))->toEqual(StatsSnapshot::fromStorable($raw['fr'])?->toArray('fr'))
        ->and($cached->metric(PublicMetric::Members))->toBe(1)
        ->and($cached->metric(PublicMetric::Members))->toBe($first->metric(PublicMetric::Members))
        ->and($cached->generatedAt()->toIso8601String())->toBe($first->generatedAt()->toIso8601String());
});

it('rebuilds a snapshot from its storable form and rejects anything else', function (): void {
    $snapshot = StatsSnapshot::unavailable(CarbonImmutable::parse('2026-11-16T10:00:00+01:00'));
    $storable = $snapshot->toStorable();

    expect($storable)->toBe([
        'metrics' => $snapshot->metrics,
        'charts' => $snapshot->charts,
        'generated_at' => '2026-11-16T10:00:00+01:00',
    ])
        ->and(StatsSnapshot::fromStorable($storable)?->toArray('en'))->toBe($snapshot->toArray('en'))
        ->and(StatsSnapshot::fromStorable(null))->toBeNull()
        ->and(StatsSnapshot::fromStorable($snapshot))->toBeNull()
        ->and(StatsSnapshot::fromStorable(['metrics' => [], 'charts' => []]))->toBeNull()
        ->and(StatsSnapshot::fromStorable(['metrics' => 'x', 'charts' => [], 'generated_at' => '2026-11-16']))->toBeNull()
        ->and(StatsSnapshot::fromStorable([...$storable, 'generated_at' => 'not a date']))->toBeNull();
});

it('computes a cold cache under the stats lock, stores it and releases the lock', function (): void {
    Cache::forget(CachedPublicStats::CACHE_KEY);

    expect(freshStats())->toBeInstanceOf(StatsSnapshot::class)
        ->and(Cache::get(CachedPublicStats::CACHE_KEY))->toBeArray()->toHaveKeys(['ar', 'fr', 'en']);

    $lock = Cache::lock(CachedPublicStats::LOCK_KEY, 30);
    expect($lock->get())->toBeTrue();
    $lock->release();
});

it('computes without storing when another process holds the lock too long', function (): void {
    Cache::forget(CachedPublicStats::CACHE_KEY);
    $lock = Cache::lock(CachedPublicStats::LOCK_KEY, 30);
    $lock->get();

    $stats = new class(app(MemberStatistics::class), app(ShowcaseStatistics::class)) extends CachedPublicStats
    {
        public const int LOCK_WAIT_SECONDS = 0;
    };

    expect($stats->snapshot())->toBeInstanceOf(StatsSnapshot::class)
        ->and(Cache::get(CachedPublicStats::CACHE_KEY))->toBeNull();

    $lock->release();
});

it('lets later modules register metric providers', function (): void {
    app(PublicStats::class)->extend(PublicMetric::VerifiedHours, FixedVerifiedHours::class);

    // The registration survives the request-scoped service being rebuilt (Octane).
    $snapshot = freshStats();

    expect($snapshot->metric(PublicMetric::VerifiedHours))->toBe(4242)
        ->and($snapshot->metricSource(PublicMetric::VerifiedHours))->toBe('live');
});

it('refreshes the cache from the queued job and schedules it every five minutes', function (): void {
    createUser(Role::Teacher);
    Cache::forget(CachedPublicStats::CACHE_KEY);

    (new RefreshPublicStats)->handle(app(PublicStats::class));

    expect(StatsSnapshot::fromStorable(Cache::get(CachedPublicStats::CACHE_KEY)['ar'])?->metric(PublicMetric::Teachers))->toBe(1);

    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event): bool => $event instanceof CallbackEvent && str_contains((string) $event->description, RefreshPublicStats::class));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('*/5 * * * *')
        ->and($event->onOneServer)->toBeTrue()
        ->and($event->withoutOverlapping)->toBeTrue()
        ->and((new RefreshPublicStats)->uniqueFor)->toBe(240);
});

it('stores the guest numbers when a student of institution B fills a cold cache', function (): void {
    seedPopulation();
    $guest = freshStats()->toArray('ar');

    $institutionB = createInstitution();
    $student = createUser(Role::Student, ['institution_id' => $institutionB->id, 'locale' => Locale::Ar]);
    $guestWithB = freshStats()->toArray('ar');

    Cache::forget(CachedPublicStats::CACHE_KEY);
    app()->forgetScopedInstances();
    $this->actingAs($student);
    expect(app(CurrentInstitution::class)->isRestricted())->toBeTrue();

    $member = app(PublicStats::class)->snapshot()->toArray('ar');

    expect($member['metrics'])->toEqual($guestWithB['metrics'])
        ->and($member['metrics']['members']['value'])->toBe($guest['metrics']['members']['value'] + 1);
});

it('stores the guest numbers when a national admin viewing institution B fills a cold cache', function (): void {
    seedPopulation();
    $institutionB = createInstitution();
    createUser(Role::Student, ['institution_id' => $institutionB->id]);
    $guest = freshStats()->toArray('ar');

    Cache::forget(CachedPublicStats::CACHE_KEY);
    app()->forgetScopedInstances();

    $metrics = app(CurrentInstitution::class)->runFor($institutionB, fn (): array => app(PublicStats::class)->snapshot()->toArray('ar')['metrics']);

    expect($metrics)->toEqual($guest['metrics']);
});

it('refreshes platform-wide numbers in a job hydrated with a restricted context', function (): void {
    seedPopulation();
    $institutionB = createInstitution();
    $guest = freshStats()->toArray('ar');

    Cache::forget(CachedPublicStats::CACHE_KEY);

    app(CurrentInstitution::class)->runFor($institutionB, function (): void {
        (new RefreshPublicStats)->handle(app(PublicStats::class));
    });

    expect(StatsSnapshot::fromStorable(Cache::get(CachedPublicStats::CACHE_KEY)['ar'])?->toArray('ar')['metrics'])->toEqual($guest['metrics']);
});

it('never counts a suspended or pending member', function (): void {
    createUser(Role::Student, ['status' => AccountStatus::Pending]);

    expect(freshStats()->metric(PublicMetric::Members))->toBe(0);
});

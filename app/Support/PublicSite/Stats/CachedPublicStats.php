<?php

namespace App\Support\PublicSite\Stats;

use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\PublicChart;
use App\Enums\PublicMetric;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Stats\Providers\MemberStatistics;
use App\Support\PublicSite\Stats\Providers\MetricProviderRegistry;
use App\Support\PublicSite\Stats\Providers\ShowcaseStatistics;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Platform-wide public statistics (contract §6), cached forever under `asr.public_stats.v1` and refreshed every five
 * minutes by the RefreshPublicStats job.
 *
 * - Source of each metric: a provider registered by a later module (extend()) first, then the Phase 3 live definition
 *   (members, students, teachers, staff, partners, app downloads), then the showcase datasets in the demo environments,
 *   else `unavailable`. A live count of zero gives way to the showcase count when one exists (partners in demo).
 * - A cold cache is computed once under the lock `asr.public_stats.lock` (30 s); a visitor who cannot get the lock in
 *   time gets a fresh computation without storing it.
 * - Rule R1: everything is computed unrestricted, so a cache miss triggered by a signed-in member of any institution
 *   stores the same platform-wide numbers a guest would get.
 * - The numbers are computed once per refresh; chart labels (faculty names, months, goal names) are localized, so one
 *   snapshot per locale is stored under the same key and snapshot() returns the current locale's.
 */
class CachedPublicStats implements PublicStats
{
    public const string CACHE_KEY = 'asr.public_stats.v1';

    public const string LOCK_KEY = 'asr.public_stats.lock';

    public const int LOCK_SECONDS = 30;

    public const int LOCK_WAIT_SECONDS = 10;

    public function __construct(
        protected MemberStatistics $members,
        protected ShowcaseStatistics $showcase,
    ) {}

    public function snapshot(): StatsSnapshot
    {
        return CurrentInstitution::instance()->runUnrestricted(function (): StatsSnapshot {
            $stored = $this->stored();

            if ($stored === null) {
                try {
                    $stored = Cache::lock(self::LOCK_KEY, self::LOCK_SECONDS)->block(
                        static::LOCK_WAIT_SECONDS,
                        fn (): array => $this->stored() ?? $this->store($this->computeAll()),
                    );
                } catch (LockTimeoutException) {
                    $stored = $this->computeAll();
                }
            }

            return $this->pick($stored);
        });
    }

    public function refresh(): StatsSnapshot
    {
        return CurrentInstitution::instance()->runUnrestricted(fn (): StatsSnapshot => $this->pick($this->store($this->computeAll())));
    }

    public function extend(PublicMetric $metric, string $provider): void
    {
        MetricProviderRegistry::instance()->register($metric, $provider);
    }

    /**
     * The stored snapshots, or null when the cache holds nothing valid.
     *
     * @return array<string, StatsSnapshot>|null
     */
    protected function stored(): ?array
    {
        $stored = Cache::get(self::CACHE_KEY);

        if (! is_array($stored)) {
            return null;
        }

        $snapshots = [];

        foreach (Locale::cases() as $locale) {
            $snapshot = StatsSnapshot::fromStorable($stored[$locale->value] ?? null);

            if ($snapshot === null) {
                return null;
            }

            $snapshots[$locale->value] = $snapshot;
        }

        return $snapshots;
    }

    /**
     * Caches the snapshots as plain arrays (StatsSnapshot::toStorable()): the database and Redis stores unserialize
     * with `cache.serializable_classes` false, so a cached object would come back as __PHP_Incomplete_Class.
     *
     * @param  array<string, StatsSnapshot>  $snapshots
     * @return array<string, StatsSnapshot>
     */
    protected function store(array $snapshots): array
    {
        Cache::forever(self::CACHE_KEY, array_map(fn (StatsSnapshot $snapshot): array => $snapshot->toStorable(), $snapshots));

        return $snapshots;
    }

    /**
     * @param  array<string, StatsSnapshot>  $snapshots
     */
    protected function pick(array $snapshots): StatsSnapshot
    {
        return $snapshots[app()->getLocale()] ?? $snapshots[Locale::Ar->value] ?? StatsSnapshot::unavailable();
    }

    /**
     * One snapshot per locale over the same numbers.
     *
     * @return array<string, StatsSnapshot>
     */
    protected function computeAll(): array
    {
        $generatedAt = CarbonImmutable::now();
        $metrics = $this->metrics();

        $charts = [
            PublicChart::MembersByFaculty->value => [StatsSnapshot::LIVE, $this->members->membersByFaculty()],
            PublicChart::HoursPerMonth->value => [StatsSnapshot::SHOWCASE, $this->showcase->hoursPerMonth()],
            PublicChart::InitiativesPerSdg->value => [StatsSnapshot::SHOWCASE, $this->showcase->initiativesPerSdg()],
        ];

        $snapshots = [];

        foreach (Locale::cases() as $locale) {
            $localized = [];

            foreach ($charts as $chart => [$source, $series]) {
                $localized[$chart] = [
                    'source' => $series === [] ? StatsSnapshot::UNAVAILABLE : $source,
                    'series' => array_map(fn (array $point): array => [
                        'key' => $point['key'],
                        'label' => $point['labels'][$locale->value] ?? $point['key'],
                        'value' => $point['value'],
                    ], $series),
                ];
            }

            $snapshots[$locale->value] = new StatsSnapshot($metrics, $localized, $generatedAt);
        }

        return $snapshots;
    }

    /**
     * @return array<string, array{value: int|null, source: string}>
     */
    protected function metrics(): array
    {
        $registry = MetricProviderRegistry::instance();

        $live = [
            PublicMetric::Members->value => fn (): int => $this->members->members(),
            PublicMetric::Students->value => fn (): int => $this->members->membersOfType(MemberType::Student),
            PublicMetric::Teachers->value => fn (): int => $this->members->membersOfType(MemberType::Teacher),
            PublicMetric::Staff->value => fn (): int => $this->members->membersOfType(MemberType::Staff),
            PublicMetric::Partners->value => fn (): int => $this->members->partners(),
            PublicMetric::AppDownloads->value => fn (): int => $this->members->appDownloads(),
        ];

        $showcase = [
            PublicMetric::Partners->value => fn (): ?int => $this->showcase->partners(),
            PublicMetric::VerifiedHours->value => fn (): ?int => $this->showcase->verifiedHours(),
            PublicMetric::InitiativesCompleted->value => fn (): ?int => $this->showcase->initiativesCompleted(),
            PublicMetric::Beneficiaries->value => fn (): ?int => $this->showcase->beneficiaries(),
            PublicMetric::ProjectsIncubated->value => fn (): ?int => $this->showcase->projectsIncubated(),
        ];

        $metrics = [];

        foreach (PublicMetric::cases() as $metric) {
            $key = $metric->value;
            $provided = $this->provided($registry, $metric);

            if ($provided !== null) {
                $metrics[$key] = ['value' => $provided, 'source' => StatsSnapshot::LIVE];

                continue;
            }

            $liveValue = isset($live[$key]) ? $live[$key]() : null;
            $showcaseValue = isset($showcase[$key]) ? $showcase[$key]() : null;

            $metrics[$key] = match (true) {
                $liveValue !== null && ($liveValue > 0 || $showcaseValue === null) => ['value' => $liveValue, 'source' => StatsSnapshot::LIVE],
                $showcaseValue !== null => ['value' => $showcaseValue, 'source' => StatsSnapshot::SHOWCASE],
                default => ['value' => null, 'source' => StatsSnapshot::UNAVAILABLE],
            };
        }

        return $metrics;
    }

    protected function provided(MetricProviderRegistry $registry, PublicMetric $metric): ?int
    {
        try {
            return $registry->value($metric);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}

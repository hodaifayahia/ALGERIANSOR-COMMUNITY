<?php

namespace App\Support\Insights;

use App\Enums\AccountStatus;
use App\Enums\EventStatus;
use App\Enums\HoursStatus;
use App\Enums\ProjectStatus;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Institutions\InstitutionMode;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Admin dashboard numbers of the current institution view (Phase 9 contract §6.2, ADR P9-D): every query goes through
 * the models' InstitutionScope, so a restricted member sees their institution and a national admin the institution
 * they selected or all of them. Results are cached per view, metric and hour (`asr.insights.cache_ttl`). Monthly
 * buckets are built in PHP from the timestamps of a bounded window (no database-specific date functions).
 */
final class InstitutionInsights
{
    /**
     * @return array{members: int, posts_30d: int, events_held_30d: int, attendance_30d: int, volunteer_hours: float, projects_active: int, certificates: int}
     */
    public function kpis(): array
    {
        /** @var array{members: int, posts_30d: int, events_held_30d: int, attendance_30d: int, volunteer_hours: float, projects_active: int, certificates: int} */
        return $this->remember('kpis', function (): array {
            $now = CarbonImmutable::now();
            $since = $now->subDays(30);

            return [
                'members' => $this->members()->count(),
                'posts_30d' => $this->posts()->where('created_at', '>=', $since)->count(),
                'events_held_30d' => $this->heldEvents()->whereBetween('ends_at', [$since, $now])->count(),
                'attendance_30d' => $this->checkIns()->whereBetween('checked_in_at', [$since, $now])->count(),
                'volunteer_hours' => round((float) $this->approvedHours()->sum('hours'), 2),
                'projects_active' => $this->activeProjects()->count(),
                'certificates' => $this->certificates()->count(),
            ];
        });
    }

    /**
     * Six monthly values per KPI, oldest to newest: new active members, posts, events held, check-ins, approved hours
     * (by day worked), active projects (by creation) and certificates (by issue date).
     *
     * @return array<string, list<int|float>>
     */
    public function sparklines(): array
    {
        /** @var array<string, list<int|float>> */
        return $this->remember('sparklines', function (): array {
            $months = $this->months((int) config('asr.insights.sparkline_months', 6));

            return [
                'members' => $this->monthly($this->members(), 'created_at', $months),
                'posts_30d' => $this->monthly($this->posts(), 'created_at', $months),
                'events_held_30d' => $this->monthly($this->heldEvents(), 'ends_at', $months),
                'attendance_30d' => $this->monthly($this->checkIns(), 'checked_in_at', $months),
                'volunteer_hours' => $this->monthly($this->approvedHours(), 'worked_on', $months, 'hours'),
                'projects_active' => $this->monthly($this->activeProjects(), 'created_at', $months),
                'certificates' => $this->monthly($this->certificates(), 'issued_at', $months),
            ];
        });
    }

    /**
     * Twelve months of posts, check-ins, approved volunteer hours and new members; labels are localised month names.
     *
     * @return array{labels: list<string>, series: array<string, list<int|float>>}
     */
    public function trends(): array
    {
        $months = $this->months((int) config('asr.insights.trend_months', 12));

        /** @var array<string, list<int|float>> $series */
        $series = $this->remember('trends', fn (): array => [
            'posts' => $this->monthly($this->posts(), 'created_at', $months),
            'check_ins' => $this->monthly($this->checkIns(), 'checked_in_at', $months),
            'volunteer_hours' => $this->monthly($this->approvedHours(), 'worked_on', $months, 'hours'),
            'new_members' => $this->monthly($this->members(), 'created_at', $months),
        ]);

        return [
            'labels' => array_map(
                static fn (CarbonImmutable $month): string => $month->translatedFormat('M Y'),
                $months,
            ),
            'series' => $series,
        ];
    }

    /**
     * Cache key of a metric for the current view and hour: `insights:{institutionId|all}:{metric}:{Y-m-d-H}`.
     */
    public function cacheKey(string $metric): string
    {
        $institutions = CurrentInstitution::instance();
        $scope = match ($institutions->mode()) {
            InstitutionMode::Member, InstitutionMode::National => (string) $institutions->id(),
            InstitutionMode::Closed => 'none',
            default => 'all',
        };

        return "insights:{$scope}:{$metric}:".CarbonImmutable::now()->format('Y-m-d-H');
    }

    /**
     * @template TValue
     *
     * @param  Closure(): TValue  $callback
     * @return TValue
     */
    private function remember(string $metric, Closure $callback): mixed
    {
        return Cache::remember($this->cacheKey($metric), (int) config('asr.insights.cache_ttl', 600), $callback);
    }

    /**
     * @return Builder<User>
     */
    private function members(): Builder
    {
        return User::query()->where('status', AccountStatus::Active->value);
    }

    /**
     * @return Builder<Post>
     */
    private function posts(): Builder
    {
        return Post::query()->visible();
    }

    /**
     * @return Builder<Event>
     */
    private function heldEvents(): Builder
    {
        return Event::query()->where('status', '!=', EventStatus::Cancelled->value);
    }

    /**
     * Check-ins of the events of the view (registrations carry no institution: theirs is their event's).
     *
     * @return Builder<EventRegistration>
     */
    private function checkIns(): Builder
    {
        return EventRegistration::query()->whereNotNull('checked_in_at')->whereHas('event');
    }

    /**
     * @return Builder<VolunteerHour>
     */
    private function approvedHours(): Builder
    {
        return VolunteerHour::query()->where('status', HoursStatus::Approved->value);
    }

    /**
     * @return Builder<Project>
     */
    private function activeProjects(): Builder
    {
        return Project::query()->whereIn('status', [ProjectStatus::Accepted->value, ProjectStatus::InProgress->value]);
    }

    /**
     * @return Builder<Certificate>
     */
    private function certificates(): Builder
    {
        return Certificate::query()->notRevoked();
    }

    /**
     * First day of each of the last N months, oldest first (the current month last).
     *
     * @return list<CarbonImmutable>
     */
    private function months(int $count): array
    {
        $current = CarbonImmutable::now()->startOfMonth();
        $count = max(1, $count);

        return array_map(
            static fn (int $offset): CarbonImmutable => $current->subMonths($count - 1 - $offset),
            range(0, $count - 1),
        );
    }

    /**
     * Count (or sum of `$sumColumn`) of the rows per month of `$column`, from the first month up to now.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<CarbonImmutable>  $months
     * @return list<int|float>
     */
    private function monthly(Builder $query, string $column, array $months, ?string $sumColumn = null): array
    {
        $buckets = [];

        foreach ($months as $month) {
            $buckets[$month->format('Y-m')] = 0;
        }

        /*
         * Bounds as strings in the column's own format: a date column ("Y-m-d") compared with a datetime string would
         * drop the first day of the window on SQLite (string comparison).
         */
        $isDateColumn = $column === 'worked_on';
        $from = $isDateColumn ? $months[0]->toDateString() : $months[0]->toDateTimeString();
        $until = $isDateColumn ? CarbonImmutable::now()->toDateString() : CarbonImmutable::now()->toDateTimeString();

        $rows = $query
            ->where($column, '>=', $from)
            ->where($column, '<=', $until)
            ->toBase()
            ->get($sumColumn === null ? [$column] : [$column, $sumColumn]);

        foreach ($rows as $row) {
            $key = CarbonImmutable::parse((string) $row->{$column})->format('Y-m');

            if (array_key_exists($key, $buckets)) {
                $buckets[$key] += $sumColumn === null ? 1 : (float) $row->{$sumColumn};
            }
        }

        if ($sumColumn !== null) {
            return array_values(array_map(static fn (int|float $value): float => round((float) $value, 2), $buckets));
        }

        return array_values($buckets);
    }
}

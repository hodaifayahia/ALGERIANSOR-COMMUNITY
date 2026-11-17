<?php

use App\Enums\AccountStatus;
use App\Enums\EventStatus;
use App\Enums\HoursStatus;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Institution;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Insights\InstitutionInsights;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Quality\Support\QualityWorld;

/*
 * InstitutionInsights (Phase 9 contract §6.2, ADR P9-D): exact KPIs, sparklines and trends on QualityWorld for
 * institution A, institution B and the national view, exclusions (hidden/trashed posts, cancelled events, pending
 * hours, draft projects, revoked certificates, another institution) and the per-view hourly cache.
 */

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-17 10:00:00'));
    $this->world = $world = QualityWorld::create();

    CurrentInstitution::instance()->runUnrestricted(function () use ($world): void {
        $a = $world->a;

        // Events: A's event ended three days ago; a cancelled one also ended (excluded); B's event is still ahead.
        $world->event['a']->forceFill(['starts_at' => now()->subDays(3)->subHours(2), 'ends_at' => now()->subDays(3)])->save();
        Event::factory()->forInstitution($a)->organisedBy($world->teacher['a'])->create([
            'status' => EventStatus::Cancelled,
            'starts_at' => now()->subDays(2)->subHours(2),
            'ends_at' => now()->subDays(2),
        ]);

        // Posts: one in August (sparkline only), one hidden and one trashed (never counted).
        $post = fn (array $attributes): Post => Post::factory()->create([
            'space_id' => $world->openSpace['a']->id,
            'user_id' => $world->member['a']->id,
            ...$attributes,
        ]);
        $post([])->forceFill(['created_at' => '2026-08-10 09:00:00'])->save();
        $post(['hidden_at' => now()]);
        $post([])->delete();

        // Hours: A 3.5 (November) + 2.0 on the first day of the sparkline window (June) + a pending 5.0; B 4.0.
        $world->hours['a']->forceFill(['hours' => '3.50', 'worked_on' => '2026-11-10'])->save();
        $world->hours['b']->forceFill(['hours' => '4.00', 'worked_on' => '2026-11-12'])->save();
        $hours = fn (string $amount, string $workedOn, HoursStatus $status): VolunteerHour => VolunteerHour::factory()->create([
            'institution_id' => $a->getKey(),
            'initiative_id' => $world->initiative['a']->getKey(),
            'user_id' => $world->member['a']->getKey(),
            'hours' => $amount,
            'worked_on' => $workedOn,
            'status' => $status,
        ]);
        $hours('2.00', '2026-06-01', HoursStatus::Approved);
        $hours('5.00', '2026-11-11', HoursStatus::Pending);

        // A draft project and a revoked certificate in A (not counted).
        Project::factory()->forInstitution($a)->withTeam($world->member['a'])->create();
        Certificate::factory()->forUser($world->member['a'])->revoked()->create();
    });
});

/**
 * Active members of one institution (or of the whole platform), counted without the institution scope.
 */
function activeMembersOf(?Institution $institution): int
{
    return User::withoutGlobalScopes()
        ->whereNull('deleted_at')
        ->where('status', AccountStatus::Active->value)
        ->when($institution !== null, fn ($query) => $query->where('institution_id', $institution?->getKey()))
        ->count();
}

it('computes the KPIs of institution A for its institution administrator', function (): void {
    QualityWorld::actingInPanel($this->world->admin['a'], 'admin');

    expect(app(InstitutionInsights::class)->kpis())->toBe([
        'members' => activeMembersOf($this->world->a),
        'posts_30d' => 2,
        'events_held_30d' => 1,
        'attendance_30d' => 1,
        'volunteer_hours' => 5.5,
        'projects_active' => 2,
        'certificates' => 1,
    ]);
});

it('computes the KPIs of institution B without anything of A', function (): void {
    QualityWorld::actingInPanel($this->world->admin['b'], 'admin');

    expect(app(InstitutionInsights::class)->kpis())->toBe([
        'members' => activeMembersOf($this->world->b),
        'posts_30d' => 2,
        'events_held_30d' => 0,
        'attendance_30d' => 1,
        'volunteer_hours' => 4.0,
        'projects_active' => 2,
        'certificates' => 1,
    ]);
});

it('follows the institution a national administrator selects, and sums every institution in the national view', function (): void {
    QualityWorld::actingInPanel($this->world->national, 'admin');

    expect(CurrentInstitution::instance()->isRestricted())->toBeFalse()
        ->and(app(InstitutionInsights::class)->kpis())->toBe([
            'members' => activeMembersOf(null),
            'posts_30d' => 4,
            'events_held_30d' => 1,
            'attendance_30d' => 2,
            'volunteer_hours' => 9.5,
            'projects_active' => 4,
            'certificates' => 2,
        ]);

    CurrentInstitution::instance()->viewAs($this->world->b->id);

    expect(app(InstitutionInsights::class)->kpis()['volunteer_hours'])->toBe(4.0)
        ->and(app(InstitutionInsights::class)->kpis()['members'])->toBe(activeMembersOf($this->world->b));
});

it('builds six monthly sparkline values per KPI, oldest first', function (): void {
    QualityWorld::actingInPanel($this->world->admin['a'], 'admin');

    $sparklines = app(InstitutionInsights::class)->sparklines();

    expect(array_keys($sparklines))->toBe(['members', 'posts_30d', 'events_held_30d', 'attendance_30d', 'volunteer_hours', 'projects_active', 'certificates'])
        ->and($sparklines['posts_30d'])->toBe([0, 0, 1, 0, 0, 2])
        ->and($sparklines['volunteer_hours'])->toBe([2.0, 0.0, 0.0, 0.0, 0.0, 3.5])
        ->and($sparklines['events_held_30d'])->toBe([0, 0, 0, 0, 0, 1])
        ->and($sparklines['attendance_30d'])->toBe([0, 0, 0, 0, 0, 1])
        ->and($sparklines['projects_active'])->toBe([0, 0, 0, 0, 0, 2])
        ->and($sparklines['certificates'])->toBe([0, 0, 0, 0, 0, 1])
        ->and($sparklines['members'])->toBe([0, 0, 0, 0, 0, activeMembersOf($this->world->a)]);
});

it('builds twelve months of trends with localised month labels', function (): void {
    QualityWorld::actingInPanel($this->world->national, 'admin');
    app()->setLocale('ar');

    $trends = app(InstitutionInsights::class)->trends();

    expect($trends['labels'])->toHaveCount(12)
        ->and($trends['labels'][0])->toBe(CarbonImmutable::parse('2025-12-01')->locale('ar')->translatedFormat('M Y'))
        ->and($trends['labels'][11])->toBe(CarbonImmutable::parse('2026-11-01')->locale('ar')->translatedFormat('M Y'))
        ->and(array_keys($trends['series']))->toBe(['posts', 'check_ins', 'volunteer_hours', 'new_members'])
        ->and($trends['series']['posts'])->toBe([0, 0, 0, 0, 0, 0, 0, 0, 1, 0, 0, 4])
        ->and($trends['series']['check_ins'])->toBe([0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 2])
        ->and($trends['series']['volunteer_hours'])->toBe([0.0, 0.0, 0.0, 0.0, 0.0, 0.0, 2.0, 0.0, 0.0, 0.0, 0.0, 7.5])
        ->and($trends['series']['new_members'][11])->toBe(activeMembersOf(null));

    app()->setLocale('fr');

    expect(app(InstitutionInsights::class)->trends()['labels'][11])->toBe(CarbonImmutable::parse('2026-11-01')->locale('fr')->translatedFormat('M Y'));
});

it('caches each metric per institution view and hour', function (): void {
    QualityWorld::actingInPanel($this->world->admin['a'], 'admin');
    $insights = app(InstitutionInsights::class);

    expect($insights->cacheKey('kpis'))->toBe('insights:'.$this->world->a->id.':kpis:2026-11-17-10');

    $first = $insights->kpis();
    $insights->sparklines();
    $insights->trends();

    DB::enableQueryLog();
    DB::flushQueryLog();

    expect($insights->kpis())->toBe($first);
    $insights->sparklines();
    $insights->trends();

    expect(DB::getQueryLog())->toBe([])
        ->and(Cache::has('insights:'.$this->world->a->id.':kpis:2026-11-17-10'))->toBeTrue();

    QualityWorld::actingInPanel($this->world->national, 'admin');

    expect($insights->cacheKey('kpis'))->toBe('insights:all:kpis:2026-11-17-10')
        ->and($insights->kpis()['volunteer_hours'])->toBe(9.5);

    CurrentInstitution::instance()->viewAs($this->world->b->id);

    expect($insights->cacheKey('trends'))->toBe('insights:'.$this->world->b->id.':trends:2026-11-17-10')
        ->and($insights->kpis()['volunteer_hours'])->toBe(4.0);
});

it('refreshes the numbers in the next hour', function (): void {
    QualityWorld::actingInPanel($this->world->admin['a'], 'admin');
    $insights = app(InstitutionInsights::class);

    expect($insights->kpis()['certificates'])->toBe(1);

    CurrentInstitution::instance()->runUnrestricted(fn (): Certificate => Certificate::factory()->forUser($this->world->member['a'])->create());

    expect($insights->kpis()['certificates'])->toBe(1);

    $this->travel(1)->hours();

    expect($insights->kpis()['certificates'])->toBe(2);
});

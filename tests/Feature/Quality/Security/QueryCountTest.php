<?php

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\Post;
use App\Models\TalentProfile;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Institutions\CurrentInstitution;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

/*
 * N+1 guard on the hot spots (Phase 9 contract §7.4): the number of queries of a page does not grow with the number of
 * rows it lists (3 rows, then 10 rows: same count).
 */

/**
 * Queries run by one request.
 */
function queriesFor(Closure $request): int
{
    app('auth')->forgetGuards();
    DB::flushQueryLog();
    DB::enableQueryLog();

    $request();

    $count = count(DB::getQueryLog());
    DB::disableQueryLog();

    return $count;
}

/**
 * Seeds `$rows` rows through `$seed`, measures the request, then grows to 10 rows and measures again.
 *
 * @return array{0: int, 1: int}
 */
function queryCountsFor(Closure $seed, Closure $request): array
{
    $seed(3);
    queriesFor($request);
    $few = queriesFor($request);

    $seed(7);
    $many = queriesFor($request);

    return [$few, $many];
}

function unrestricted(Closure $callback): mixed
{
    return CurrentInstitution::instance()->runUnrestricted($callback);
}

beforeEach(function (): void {
    // Sanctum writes `last_used_at` only when it changes: a frozen clock keeps that write out of the counts.
    $this->freezeTime();
    $this->world = QualityWorld::create();
    $this->member = $this->world->member['a'];
});

it('lists events with a constant number of queries', function (): void {
    $world = $this->world;

    [$few, $many] = queryCountsFor(
        fn (int $rows) => unrestricted(fn () => Event::factory()->count($rows)->forInstitution($world->a)->organisedBy($world->teacher['a'])->published()->create()
            ->each(fn (Event $event) => EventRegistration::factory()->for($event)->for(User::factory()->forInstitution($world->a)->student())->create())),
        fn () => actingAs($this->member)->get('/student/events')->assertOk()->assertSee(QualityWorld::TERM),
    );

    expect($many)->toBe($few);
});

it('lists initiatives with a constant number of queries', function (): void {
    $world = $this->world;

    [$few, $many] = queryCountsFor(
        fn (int $rows) => unrestricted(fn () => Initiative::factory()->count($rows)->forInstitution($world->a)->supervisedBy($world->teacher['a'])->open()->create()
            ->each(fn (Initiative $initiative) => VolunteerHour::factory()->approved()->create([
                'institution_id' => $world->a->id,
                'initiative_id' => $initiative->id,
                'user_id' => $this->member->id,
            ]))),
        fn () => actingAs($this->member)->get('/student/volunteering')->assertOk(),
    );

    expect($many)->toBe($few);
});

it('lists the talent directory with a constant number of queries', function (): void {
    $world = $this->world;

    [$few, $many] = queryCountsFor(
        fn (int $rows) => unrestricted(fn () => collect(range(1, $rows))->each(
            fn () => TalentProfile::factory()->forUser(User::factory()->forInstitution($world->a)->student()->create())->create(),
        )),
        fn () => actingAs($this->member)->get('/student/talents')->assertOk(),
    );

    expect($many)->toBe($few);
});

it('shows the community feed and a space with a constant number of queries', function (string $page): void {
    $world = $this->world;
    $space = $world->openSpace['a'];
    $url = $page === 'feed' ? '/student/community' : '/student/community/spaces/'.$space->uuid;

    [$few, $many] = queryCountsFor(
        fn (int $rows) => unrestricted(fn () => Post::factory()->count($rows)->create([
            'institution_id' => $world->a->id,
            'space_id' => $space->id,
            'user_id' => $world->teacher['a']->id,
        ])),
        fn () => actingAs($this->member)->get($url)->assertOk(),
    );

    expect($many)->toBe($few);
})->with(['feed', 'space']);

it('lists notifications with a constant number of queries', function (string $channel): void {
    $member = $this->member;
    $token = $member->createToken('Pixel', ['mobile'], now()->addDay())->plainTextToken;

    [$few, $many] = queryCountsFor(
        fn (int $rows) => collect(range(1, $rows))->each(
            fn (int $i) => Notification::make()->title('إشعار '.$i)->sendToDatabase($member),
        ),
        fn () => $channel === 'panel'
            ? actingAs($member)->get('/student/notifications')->assertOk()
            : getJson('/api/v1/notifications', ['Authorization' => 'Bearer '.$token])->assertOk(),
    );

    expect($many)->toBe($few);
})->with(['panel', 'api']);

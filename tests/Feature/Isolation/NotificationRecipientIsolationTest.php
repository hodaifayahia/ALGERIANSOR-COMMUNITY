<?php

use App\Enums\ReportReason;
use App\Notifications\Community\ContentAutoHidden;
use App\Notifications\Events\EventCancelled;
use App\Notifications\Volunteering\VolunteerHoursSubmitted;
use App\Settings\CommunitySettings;
use App\Support\Community\ReportService;
use App\Support\Events\EventService;
use App\Support\Volunteering\VolunteerHoursService;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Quality\Support\QualityWorld;

use function Pest\Laravel\actingAs;

/*
 * Isolation of the institution-driven notifications (contract §9.3): the members told about an action in institution
 * A are A's own (space moderators, the supervisor, the registrants); B's administrator, teacher and members receive
 * nothing.
 */

/**
 * @param  class-string  $notification
 */
function assertNothingSentToInstitutionB(QualityWorld $world, string $notification): void
{
    foreach ([$world->admin['b'], $world->teacher['b'], $world->member['b']] as $user) {
        Notification::assertNotSentTo($user, $notification);
    }
}

beforeEach(function (): void {
    Notification::fake();

    $this->world = QualityWorld::create();
});

it('tells only the moderators of A\'s space when reports hide a post of A', function (): void {
    /** @var QualityWorld $world */
    $world = $this->world;
    $settings = app(CommunitySettings::class);
    $settings->auto_hide_threshold = 2;
    $settings->save();

    $reports = app(ReportService::class);

    foreach ([$world->outsiderA, $world->mediaCell] as $reporter) {
        actingAs($reporter);
        $reports->report($reporter, $world->openPost['a'], ReportReason::Spam);
    }

    expect($world->openPost['a']->fresh()->hidden_at)->not->toBeNull();

    Notification::assertSentTo($world->teacher['a'], ContentAutoHidden::class);
    assertNothingSentToInstitutionB($world, ContentAutoHidden::class);
});

it('tells only A\'s supervisor when a volunteer of A submits hours', function (): void {
    /** @var QualityWorld $world */
    $world = $this->world;
    actingAs($world->member['a']);

    app(VolunteerHoursService::class)->log($world->member['a'], $world->initiative['a'], [
        'worked_on' => now()->toDateString(),
        'hours' => '2.5',
        'description' => 'جني الزيتون مع الجمعية.',
    ]);

    Notification::assertSentTo($world->teacher['a'], VolunteerHoursSubmitted::class);
    Notification::assertNotSentTo($world->admin['a'], VolunteerHoursSubmitted::class);
    assertNothingSentToInstitutionB($world, VolunteerHoursSubmitted::class);
});

it('tells only A\'s registrants when an event of A is cancelled', function (): void {
    /** @var QualityWorld $world */
    $world = $this->world;
    actingAs($world->teacher['a']);

    app(EventService::class)->cancel($world->teacher['a'], $world->event['a']);

    Notification::assertSentToTimes($world->member['a'], EventCancelled::class, 1);
    Notification::assertNotSentTo($world->admin['a'], EventCancelled::class);
    Notification::assertNotSentTo($world->outsiderA, EventCancelled::class);
    assertNothingSentToInstitutionB($world, EventCancelled::class);
});

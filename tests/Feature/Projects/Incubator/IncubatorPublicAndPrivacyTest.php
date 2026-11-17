<?php

use App\Enums\MfiStage;
use App\Enums\NotificationCategory;
use App\Enums\PitchDayStatus;
use App\Models\LeanCanvas;
use App\Models\MfiFeedback;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Models\User;
use App\Notifications\Incubator\JurorAssigned;
use App\Notifications\Incubator\MentorChosen;
use App\Notifications\Incubator\MentorFeedbackPosted;
use App\Notifications\Incubator\PitchDayResults;
use App\Notifications\Incubator\StageReviewed;
use App\Notifications\Incubator\StageSubmitted;
use App\Support\Incubator\IncubatorEraser;
use App\Support\Incubator\JourneyService;
use App\Support\Institutions\CurrentInstitution;
use App\Support\PublicSite\Modules;
use Database\Seeders\CauseSeeder;
use Database\Seeders\DemoIncubatorSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\FacultySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Feature\Projects\Support\ProjectWorld;

use function Pest\Laravel\get;
use function Pest\Laravel\seed;

/*
 * Public /incubator (ADR P7-G), module navigation, notification content and recipients' checks (§9), the eraser and
 * export (§10, ADR P7-H) and the demo seeder (§12).
 */

/**
 * A closed pitch day of the institution with an entry for each journey, ranked in the given order.
 *
 * @param  list<MfiJourney>  $journeys
 */
function closedPitchDayWith(int $institutionId, array $journeys, PitchDayStatus $status = PitchDayStatus::Closed): PitchDay
{
    return CurrentInstitution::instance()->runUnrestricted(function () use ($institutionId, $journeys, $status): PitchDay {
        $day = PitchDay::factory()->create(['institution_id' => $institutionId, 'title' => 'يوم العرض العام', 'status' => $status]);

        foreach ($journeys as $position => $journey) {
            PitchEntry::factory()->create([
                'pitch_day_id' => $day->id,
                'mfi_journey_id' => $journey->id,
                'rank' => $position + 1,
                'average_score' => 90 - $position * 10,
                'is_winner' => true,
            ]);
        }

        return $day;
    });
}

it('shows only public winners of closed pitch days of the public institution, without names', function (string $url): void {
    $world = ProjectWorld::create();
    $journeys = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        'public' => MfiJourney::factory()->forStudent($world->outsider['a'])->atStage(MfiStage::Launch)->public()->create(['venture_name' => 'مشروع عام', 'is_social_enterprise' => true]),
        'private' => MfiJourney::factory()->forStudent($world->member['a'])->atStage(MfiStage::Pitch)->create(['venture_name' => 'مشروع خاص']),
        'scoring' => MfiJourney::factory()->forStudent($world->reviewer['a'])->atStage(MfiStage::Pitch)->public()->create(['venture_name' => 'يوم مفتوح']),
        'other' => MfiJourney::factory()->forStudent($world->outsider['b'])->atStage(MfiStage::Pitch)->public()->create(['venture_name' => 'مؤسسة أخرى']),
    ]);
    closedPitchDayWith($world->a->id, [$journeys['public'], $journeys['private']]);
    closedPitchDayWith($world->a->id, [$journeys['scoring']], PitchDayStatus::Scoring);
    closedPitchDayWith($world->b->id, [$journeys['other']]);

    get($url)
        ->assertOk()
        ->assertDontSee($world->outsider['a']->display_name)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('incubator/Index')
            ->has('stages', 5)
            ->has('winners', 1)
            ->where('winners.0.venture', 'مشروع عام')
            ->where('winners.0.rank', 1)
            ->where('winners.0.is_social_enterprise', true)
            ->where('winners.0.pitch_day', 'يوم العرض العام')
            ->missing('winners.0.student'));
})->with(['/incubator', '/fr/incubator', '/en/incubator']);

it('renders the empty public page and exposes the module in the navigation', function (): void {
    get('/incubator')->assertOk()->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('winners', 0));

    expect(Modules::available('incubator'))->toBeTrue()
        ->and(Modules::routeName('incubator'))->toBe('incubator.index');
});

it('words every notification in the projects category and links it to the recipient’s view', function (): void {
    $world = ProjectWorld::create();
    $journey = $world->journey['a'];
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $journey->id, 'stage' => MfiStage::Idea]);
    $feedback = MfiFeedback::factory()->create(['mfi_journey_id' => $journey->id, 'author_id' => $world->mentor['a']->id, 'body' => 'ملاحظة <b>مهمة</b>']);

    $submitted = new StageSubmitted($submission, $world->lead['a']);
    expect($submitted::category())->toBe(NotificationCategory::Projects)
        ->and($submitted->shouldSend($world->mentor['a'], 'database'))->toBeTrue()
        ->and($submitted->shouldSend($world->reviewer['a'], 'database'))->toBeFalse()
        ->and($submitted->toFilament($world->mentor['a'])->getBody())->toContain($world->lead['a']->display_name)
        ->and($submitted->toFilament($world->mentor['a'])->getActions())->not->toBeEmpty();

    $submission->update(['status' => 'returned', 'review_note' => 'أكمل']);
    $reviewed = new StageReviewed($submission->fresh(), $world->mentor['a']);
    expect($reviewed->shouldSend($world->lead['a'], 'database'))->toBeTrue()
        ->and($reviewed->shouldSend($world->member['a'], 'database'))->toBeFalse()
        ->and($reviewed->toFilament($world->lead['a'])->getBody())->toContain('أكمل');

    $posted = new MentorFeedbackPosted($feedback, $world->mentor['a']);
    expect($posted->shouldSend($world->lead['a'], 'database'))->toBeTrue()
        ->and($posted->toFilament($world->lead['a'])->getBody())->toContain('&lt;b&gt;');

    $chosen = new MentorChosen($journey, $world->lead['a']);
    expect($chosen->shouldSend($world->mentor['a'], 'database'))->toBeTrue()
        ->and($chosen->shouldSend($world->reviewer['a'], 'database'))->toBeFalse();

    $juror = new JurorAssigned($world->pitchDay['a'], $world->admin['a']);
    expect($juror->shouldSend($world->reviewer['a'], 'database'))->toBeTrue()
        ->and($juror->shouldSend($world->mentor['a'], 'database'))->toBeFalse()
        ->and($juror->toFilament($world->reviewer['a'])->getActions())->not->toBeEmpty();

    $world->entry['a']->update(['rank' => 2, 'is_winner' => true]);
    $results = new PitchDayResults($world->entry['a']->fresh(), $world->admin['a']);
    expect($results->shouldSend($world->lead['a'], 'database'))->toBeTrue()
        ->and($results->toFilament($world->lead['a'])->getBody())->toContain('2');
});

it('erases a member’s journey with its files and the pitch scores they gave', function (): void {
    $world = ProjectWorld::create();
    Notification::fake();
    $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $world->journey['a']->id, 'stage' => MfiStage::Idea]);
    $submission->addMedia(UploadedFile::fake()->createWithContent('e.pdf', "%PDF-1.4\n%%EOF"))->toMediaCollection(MfiStageSubmission::EVIDENCE_COLLECTION);
    app(JourneyService::class)->postFeedback($world->mentor['a'], $world->journey['a'], 'ملاحظة');
    PitchScore::factory()->create(['pitch_entry_id' => $world->entry['a']->id, 'juror_id' => $world->reviewer['a']->id]);

    $export = app(IncubatorEraser::class)->exportMember($world->lead['a']);
    expect($export['journey']['venture_name'])->toBe($world->journey['a']->venture_name)
        ->and($export['latest_canvas']['version'])->toBe(1)
        ->and($export['submissions'])->toHaveCount(1)
        ->and(app(IncubatorEraser::class)->exportMember($world->mentor['a'])['feedback_written'])->toBe(1);

    app(IncubatorEraser::class)->eraseMember($world->reviewer['a']);
    expect(PitchScore::query()->where('juror_id', $world->reviewer['a']->id)->exists())->toBeFalse();

    app(IncubatorEraser::class)->eraseMember($world->lead['a']);
    expect(MfiJourney::withoutGlobalScopes()->whereKey($world->journey['a']->id)->exists())->toBeFalse()
        ->and(LeanCanvas::query()->where('mfi_journey_id', $world->journey['a']->id)->exists())->toBeFalse()
        ->and(PitchEntry::query()->whereKey($world->entry['a']->id)->exists())->toBeFalse()
        ->and(Media::query()->where('collection_name', MfiStageSubmission::EVIDENCE_COLLECTION)->exists())->toBeFalse()
        ->and(MfiJourney::withoutGlobalScopes()->whereKey($world->journey['b']->id)->exists())->toBeTrue();
});

it('seeds the demo incubator once', function (): void {
    seed([RolesAndPermissionsSeeder::class, FacultySeeder::class, CauseSeeder::class, DemoUserSeeder::class, DemoIncubatorSeeder::class]);
    seed(DemoIncubatorSeeder::class);

    $closed = PitchDay::withoutGlobalScopes()->where('title', DemoIncubatorSeeder::CLOSED_DAY)->sole();
    $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->sole();
    $main = MfiJourney::withoutGlobalScopes()->where('user_id', $student->id)->sole();

    expect(MfiJourney::withoutGlobalScopes()->count())->toBe(6)
        ->and($main->stage)->toBe(MfiStage::Validation)
        ->and($main->canvases()->count())->toBe(2)
        ->and($main->feedback()->count())->toBe(2)
        ->and($main->pendingSubmission()->exists())->toBeTrue()
        ->and($closed->entries()->count())->toBe(4)
        ->and($closed->entries()->where('is_winner', true)->count())->toBe(3)
        ->and(PitchDay::withoutGlobalScopes()->where('status', PitchDayStatus::Scoring->value)->sole()->jurors()->whereKey($main->mentor_id)->exists())->toBeTrue();

    get('/incubator')->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('winners', 3));
});

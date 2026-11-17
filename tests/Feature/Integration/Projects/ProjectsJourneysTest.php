<?php

use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\MfiStage;
use App\Enums\PitchDayStatus;
use App\Enums\ProjectMemberRole;
use App\Enums\ProjectStatus;
use App\Enums\ReviewRecommendation;
use App\Models\Cause;
use App\Models\LeanCanvas;
use App\Models\MfiJourney;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectReview;
use App\Models\ProjectVote;
use App\Notifications\Incubator\JurorAssigned;
use App\Notifications\Incubator\MentorChosen;
use App\Notifications\Incubator\PitchDayResults;
use App\Notifications\Incubator\StageReviewed;
use App\Notifications\Incubator\StageSubmitted;
use App\Notifications\Projects\ProjectMemberAdded;
use App\Notifications\Projects\ProjectStatusChanged;
use App\Notifications\Projects\ProjectSubmitted;
use App\Notifications\Projects\ReviewAssigned;
use App\Notifications\Projects\ReviewSubmitted;
use App\Support\Incubator\JourneyService;
use App\Support\Incubator\PitchDayService;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Projects\ProjectService;
use App\Support\Projects\ProjectVoting;
use App\Support\Projects\ProjectWorkflow;
use App\Support\Projects\ReviewService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Projects\Support\ProjectWorld;

use function Pest\Laravel\get;

/*
 * Cross-track Phase 7 journeys (contract §13, integrator): an SRFP project from the draft to the public /projects page,
 * an MFI journey from the idea to the winners of /incubator, and the purge of a lead, through the real services.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();
});

/**
 * @return array<string, int>
 */
function projectsJourneyScores(int $score): array
{
    return ['relevance' => $score, 'feasibility' => $score, 'impact' => $score, 'innovation' => $score, 'sustainability' => $score];
}

/**
 * @return array<string, int>
 */
function projectsJourneyPitchScores(int $score): array
{
    return ['problem' => $score, 'solution' => $score, 'market' => $score, 'team' => $score, 'presentation' => $score];
}

it('takes an SRFP project from the draft to the public showcase', function (): void {
    $world = $this->world;
    $projects = app(ProjectService::class);
    $workflow = app(ProjectWorkflow::class);
    $reviews = app(ReviewService::class);
    $voting = app(ProjectVoting::class);
    $lead = $world->outsider['a'];
    $cause = CurrentInstitution::instance()->runUnrestricted(fn (): Cause => Cause::factory()->create());

    $project = $projects->create($lead, ['title' => 'حديقة الحي المشتركة', 'summary' => 'تحويل أرض مهملة إلى حديقة للحي.', 'category' => 'environment']);
    $projects->addMember($lead, $project, $world->member['a']);
    Notification::assertSentTo($world->member['a'], ProjectMemberAdded::class);

    expect(fn () => $projects->submit($lead, $project->fresh()))->toThrow(ValidationException::class);

    $projects->update($lead, $project->fresh(), [
        'problem' => 'أرض مهملة تتراكم فيها النفايات.',
        'target_community' => 'سكان الحي',
        'solution' => 'تنظيف الأرض وغرس أشجار محلية.',
        'cause_ids' => [$cause->id],
    ]);
    $projects->submit($lead, $project->fresh());
    Notification::assertSentTo($world->admin['a'], ProjectSubmitted::class);

    $workflow->assignReviewers($world->admin['a'], $project->fresh(), [$world->reviewer['a']]);
    $review = ProjectReview::query()->where('project_id', $project->id)->sole();
    Notification::assertSentTo($world->reviewer['a'], ReviewAssigned::class);

    $reviews->save($world->reviewer['a'], $review, projectsJourneyScores(3), ReviewRecommendation::Revise, 'وضّحوا الميزانية.', 'ملاحظة للجنة فقط.', true);
    Notification::assertSentTo($world->admin['a'], ReviewSubmitted::class);

    $workflow->decide($world->admin['a'], $project->fresh(), ProjectStatus::NeedsChanges, 'أضيفوا تقدير الميزانية.');
    Notification::assertSentTo($lead, ProjectStatusChanged::class, fn (ProjectStatusChanged $n): bool => $n->to === ProjectStatus::NeedsChanges);

    $projects->update($lead, $project->fresh(), ['budget_estimate' => 150000]);
    $projects->submit($lead, $project->fresh());

    // ADR P7-D: back under review at once, the review reopened as a draft with its scores kept.
    expect($project->fresh()->status)->toBe(ProjectStatus::UnderReview)
        ->and($review->fresh()->submitted_at)->toBeNull()
        ->and($review->fresh()->scores)->not->toBeEmpty();
    Notification::assertSentToTimes($world->reviewer['a'], ReviewAssigned::class, 2);

    $reviews->save($world->reviewer['a'], $review->fresh(), projectsJourneyScores(5), ReviewRecommendation::Accept, 'مشروع واضح.', null, true);
    $workflow->decide($world->admin['a'], $project->fresh(), ProjectStatus::Accepted, null);

    $voting->open($world->admin['a'], $project->fresh(), CarbonImmutable::now()->addDays(7));
    $voting->vote($world->lead['a'], $project->fresh());
    expect(fn () => $voting->vote($world->member['a'], $project->fresh()))->toThrow(AuthorizationException::class)
        ->and(fn () => $voting->vote($world->lead['b'], $project->fresh()))->toThrow(AuthorizationException::class);
    $voting->close($world->admin['a'], $project->fresh());
    $this->travel(1)->minutes();

    $workflow->start($world->admin['a'], $project->fresh());
    $workflow->complete($world->admin['a'], $project->fresh(), 'أُنجز المشروع.');

    expect($project->fresh()->status)->toBe(ProjectStatus::Completed)
        ->and($project->fresh()->completed_at)->not->toBeNull()
        ->and($project->activitiesAsSubject()->where('event', 'status_changed')->count())->toBeGreaterThanOrEqual(6);

    $publicTitles = fn (): array => collect(get('/projects')->assertOk()->viewData('page')['props']['projects'])->pluck('title')->all();
    expect($publicTitles())->not->toContain('حديقة الحي المشتركة');

    // ADR P7-G: public only once the lead consents.
    $projects->update($lead, $project->fresh(), ['is_public' => true]);

    get('/projects')
        ->assertOk()
        ->assertDontSee($lead->display_name)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('projects/Index')
            ->where('projects', fn ($cards): bool => collect($cards)->contains(fn (array $card): bool => $card['title'] === 'حديقة الحي المشتركة'
                && $card['votes'] === 1 && $card['team_size'] === 2 && $card['status'] === ProjectStatus::Completed->value
                && ! array_key_exists('lead', $card))));
});

it('takes an MFI journey from the idea to the winners of a pitch day', function (): void {
    $world = $this->world;
    $journeys = app(JourneyService::class);
    $pitch = app(PitchDayService::class);
    $student = $world->member['a'];

    $journey = $journeys->start($student, ['venture_name' => 'تمور الواحة', 'tagline' => 'من الفلاح إلى المستهلك.']);
    expect($journey->stage)->toBe(MfiStage::Idea);

    $blocks = ['problem' => 'وسطاء كثيرون.', 'solution' => 'بيع مباشر.', 'unique_value_proposition' => 'تمور طازجة بسعر عادل.'];
    $journeys->saveCanvas($student, $journey, $blocks);
    $journeys->saveCanvas($student, $journey->fresh(), $blocks);
    $second = $journeys->saveCanvas($student, $journey->fresh(), [...$blocks, 'channels' => 'الأسواق الأسبوعية.']);
    expect($second->version)->toBe(2)
        ->and(LeanCanvas::query()->where('mfi_journey_id', $journey->id)->count())->toBe(2);

    // A student may link the journey to an SRFP project of their own team (the showcased project they lead).
    $journeys->updateDetails($student, $journey->fresh(), [
        'venture_name' => 'تمور الواحة',
        'tagline' => 'من الفلاح إلى المستهلك.',
        'is_social_enterprise' => true,
        'project_id' => $world->showcased['a']->id,
        'is_public' => true,
    ]);

    $journeys->chooseMentor($student, $journey->fresh(), $world->mentor['a']);
    Notification::assertSentTo($world->mentor['a'], MentorChosen::class);

    $idea = $journeys->submitStage($student, $journey->fresh(), 'الفكرة جاهزة.');
    Notification::assertSentTo($world->mentor['a'], StageSubmitted::class);
    $journeys->reviewStage($world->mentor['a'], $idea, true, null);
    Notification::assertSentTo($student, StageReviewed::class);

    $validation = $journeys->submitStage($student, $journey->fresh(), 'مقابلات مع عشرين زبونًا.');
    $journeys->reviewStage($world->mentor['a'], $validation, false, 'أضف نتائج المقابلات.');
    expect($journey->fresh()->stage)->toBe(MfiStage::Validation);

    $journeys->reviewStage($world->admin['a'], $journeys->submitStage($student, $journey->fresh(), 'النتائج مرفقة.'), true, null);
    $journeys->reviewStage($world->mentor['a'], $journeys->submitStage($student, $journey->fresh(), 'نموذج أولي.'), true, null);
    expect($journey->fresh()->stage)->toBe(MfiStage::Pitch);

    $rival = CurrentInstitution::instance()->runUnrestricted(fn (): MfiJourney => MfiJourney::factory()->forStudent($world->outsider['a'])->atStage(MfiStage::Pitch)->public()->create(['venture_name' => 'منافس']));
    $day = CurrentInstitution::instance()->runUnrestricted(fn (): PitchDay => PitchDay::factory()->forInstitution($world->a)->create(['winners_count' => 1, 'title' => 'يوم العرض الختامي']));

    $pitch->addJuror($world->admin['a'], $day, $world->reviewer['a']);
    Notification::assertSentTo($world->reviewer['a'], JurorAssigned::class);
    $entry = $pitch->addEntry($world->admin['a'], $day, $journey->fresh());
    $rivalEntry = $pitch->addEntry($world->admin['a'], $day, $rival);
    $pitch->openScoring($world->admin['a'], $day->fresh());

    $pitch->score($world->reviewer['a'], $entry, projectsJourneyPitchScores(5), 'عرض مقنع.');
    $pitch->score($world->reviewer['a'], $rivalEntry, projectsJourneyPitchScores(3), null);
    $pitch->close($world->admin['a'], $day->fresh());

    expect($day->fresh()->status)->toBe(PitchDayStatus::Closed)
        ->and($entry->fresh()->rank)->toBe(1)
        ->and($entry->fresh()->is_winner)->toBeTrue()
        ->and($rivalEntry->fresh()->is_winner)->toBeFalse();
    Notification::assertSentTo([$student, $world->outsider['a']], PitchDayResults::class);

    get('/incubator')
        ->assertOk()
        ->assertDontSee($student->display_name)
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('incubator/Index')
            ->has('winners', 1)
            ->where('winners.0.venture', 'تمور الواحة')
            ->where('winners.0.pitch_day', 'يوم العرض الختامي')
            ->where('winners.0.is_social_enterprise', true)
            ->missing('winners.0.student'));
});

it('erases a purged lead’s projects, votes and journey and keeps what others own', function (): void {
    $world = $this->world;
    $lead = $world->lead['a'];
    $draft = $world->draft['a'];
    $alone = $world->underReview['a'];
    $journeyId = $world->journey['a']->id;

    app(ProjectVoting::class)->vote($lead, $world->showcased['a']);
    expect(ProjectVote::query()->where('user_id', $lead->id)->count())->toBe(1);

    $lead->delete();
    app(PurgeDeletedAccount::class)->handle($lead);

    expect(ProjectMember::query()->where('user_id', $lead->id)->exists())->toBeFalse()
        ->and(ProjectMember::query()->where('project_id', $draft->id)->sole()->user_id)->toBe($world->member['a']->id)
        ->and(ProjectMember::query()->where('project_id', $draft->id)->sole()->role)->toBe(ProjectMemberRole::Lead)
        ->and(Project::withoutGlobalScopes()->withTrashed()->find($alone->id))->toBeNull()
        ->and(ProjectReview::query()->whereKey($world->review['a']->id)->exists())->toBeFalse()
        ->and(ProjectVote::query()->where('user_id', $lead->id)->exists())->toBeFalse()
        ->and(MfiJourney::withoutGlobalScopes()->withTrashed()->find($journeyId))->toBeNull()
        ->and(PitchEntry::query()->whereKey($world->entry['a']->id)->exists())->toBeFalse()
        ->and(Project::withoutGlobalScopes()->find($world->showcased['a']->id))->not->toBeNull()
        ->and(MfiJourney::withoutGlobalScopes()->find($world->journey['b']->id))->not->toBeNull();
});

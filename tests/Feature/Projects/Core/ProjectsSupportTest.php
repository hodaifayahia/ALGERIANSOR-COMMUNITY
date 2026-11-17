<?php

use App\Enums\ReviewCriterion;
use App\Filament\Admin\Resources\MfiJourneys\MfiJourneyResource;
use App\Filament\Admin\Resources\Projects\ProjectResource;
use App\Filament\Shared\Pages\Incubator\MenteeJourney;
use App\Filament\Shared\Pages\Incubator\MyJourney;
use App\Filament\Shared\Pages\Incubator\PitchJury;
use App\Filament\Shared\Pages\Projects\ProjectVoting;
use App\Filament\Shared\Pages\Projects\ProjectWorkspace;
use App\Filament\Shared\Pages\Projects\ReviewProject;
use App\Settings\ProjectSettings;
use App\Support\Projects\ProjectCommittee;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\ProjectUrls;
use App\Support\Projects\RubricScorer;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * Core-complete support classes of Phase 7 (contract §6): RubricScorer (ADR P7-E), ProjectCommittee (ADR P7-J) and
 * ProjectUrls.
 */

function setRubricWeights(array $weights): void
{
    $settings = app(ProjectSettings::class);
    $settings->rubric_weights = $weights;
    $settings->save();
}

it('computes the weighted SRFP total out of 100', function (): void {
    $scorer = app(RubricScorer::class);
    $all = ['relevance' => 5, 'feasibility' => 5, 'impact' => 5, 'innovation' => 5, 'sustainability' => 5];

    expect($scorer->projectTotal($all))->toBe(100.0)
        ->and($scorer->projectTotal(array_map(fn (): int => 1, $all)))->toBe(20.0)
        // (4/5×20 + 3/5×20 + 5/5×25 + 2/5×15 + 4/5×20) / 100 × 100 = 16 + 12 + 25 + 6 + 16
        ->and($scorer->projectTotal(['relevance' => 4, 'feasibility' => 3, 'impact' => 5, 'innovation' => 2, 'sustainability' => 4]))->toBe(75.0)
        ->and($scorer->activeCriteria())->toBe(ReviewCriterion::cases());
});

it('ignores criteria with weight 0', function (): void {
    setRubricWeights(['relevance' => 50, 'feasibility' => 0, 'impact' => 50, 'innovation' => 0, 'sustainability' => 0]);
    $scorer = app(RubricScorer::class);

    expect($scorer->activeCriteria())->toBe([ReviewCriterion::Relevance, ReviewCriterion::Impact])
        ->and($scorer->projectTotal(['relevance' => 5, 'impact' => 3]))->toBe(80.0)
        ->and($scorer->projectTotal(['relevance' => 5, 'impact' => 3, 'feasibility' => 99]))->toBe(80.0);
});

it('refuses missing or out-of-range scores', function (array $scores): void {
    app(RubricScorer::class)->projectTotal($scores);
})->throws(ProjectsException::class)->with([
    'missing criterion' => [['relevance' => 5, 'feasibility' => 5, 'impact' => 5, 'innovation' => 5]],
    'zero' => [['relevance' => 0, 'feasibility' => 5, 'impact' => 5, 'innovation' => 5, 'sustainability' => 5]],
    'six' => [['relevance' => 6, 'feasibility' => 5, 'impact' => 5, 'innovation' => 5, 'sustainability' => 5]],
    'text' => [['relevance' => 'good', 'feasibility' => 5, 'impact' => 5, 'innovation' => 5, 'sustainability' => 5]],
]);

it('computes the pitch total as the mean out of 100', function (): void {
    $scorer = app(RubricScorer::class);

    expect($scorer->pitchTotal(['problem' => 5, 'solution' => 4, 'market' => 3, 'team' => 4, 'presentation' => 5]))->toBe(84.0)
        ->and($scorer->pitchTotal(['problem' => 1, 'solution' => 1, 'market' => 1, 'team' => 1, 'presentation' => 2]))->toBe(24.0)
        ->and(fn () => $scorer->pitchTotal(['problem' => 5]))->toThrow(ProjectsException::class);
});

it('finds the committee of an institution, else the national administrators', function (): void {
    $world = ProjectWorld::create();
    $committee = app(ProjectCommittee::class);

    expect($committee->for($world->a->id, 'Update:Project')->pluck('id')->all())->toBe([$world->admin['a']->id])
        ->and($committee->for($world->b->id, 'Update:MfiJourney')->pluck('id')->all())->toBe([$world->admin['b']->id]);

    $world->admin['b']->forceFill(['status' => 'suspended'])->save();
    $empty = createInstitution();

    expect($committee->for($world->b->id, 'Update:Project')->pluck('id')->all())->toBe([$world->national->id])
        ->and($committee->for($empty->id, 'Update:Project')->pluck('id')->all())->toBe([$world->national->id])
        ->and($committee->for($world->a->id, 'Unknown:Permission')->count())->toBe(0);
});

it('links each member to the page of their panel, or to nothing', function (): void {
    $world = ProjectWorld::create();
    $urls = app(ProjectUrls::class);

    expect($urls->workspace($world->draft['a'], $world->member['a']))->toBe(ProjectWorkspace::getUrl(['project' => $world->draft['a']->uuid], panel: 'student'))
        ->and($urls->workspace($world->draft['a'], $world->outsider['a']))->toBeNull()
        ->and($urls->review($world->review['a'], $world->reviewer['a']))->toBe(ReviewProject::getUrl(['review' => $world->review['a']->uuid], panel: 'teacher'))
        ->and($urls->review($world->review['a'], $world->mentor['a']))->toBeNull()
        ->and($urls->voting($world->lead['a']))->toBe(ProjectVoting::getUrl(panel: 'student'))
        ->and($urls->voting($world->reviewer['a']))->toBe(ProjectVoting::getUrl(panel: 'teacher'))
        ->and($urls->voting($world->admin['a']))->toBeNull()
        ->and($urls->committeeProject($world->draft['a'], $world->admin['a']))->toBe(ProjectResource::getUrl('view', ['record' => $world->draft['a']->uuid], panel: 'admin'))
        ->and($urls->committeeProject($world->draft['a'], $world->lead['a']))->toBeNull()
        ->and($urls->journey($world->journey['a'], $world->lead['a']))->toBe(MyJourney::getUrl(panel: 'student'))
        ->and($urls->journey($world->journey['a'], $world->mentor['a']))->toBe(MenteeJourney::getUrl(['journey' => $world->journey['a']->uuid], panel: 'teacher'))
        ->and($urls->journey($world->journey['a'], $world->admin['a']))->toBe(MfiJourneyResource::getUrl('view', ['record' => $world->journey['a']->uuid], panel: 'admin'))
        ->and($urls->journey($world->journey['a'], $world->outsider['a']))->toBeNull()
        ->and($urls->pitchJury($world->pitchDay['a'], $world->reviewer['a']))->toBe(PitchJury::getUrl(['day' => $world->pitchDay['a']->uuid], panel: 'teacher'))
        ->and($urls->pitchJury($world->pitchDay['a'], $world->partner))->toBeNull();
});

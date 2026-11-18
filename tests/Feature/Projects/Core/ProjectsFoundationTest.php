<?php

use App\Enums\Locale;
use App\Enums\MfiStage;
use App\Enums\NotificationCategory;
use App\Enums\PitchCriterion;
use App\Enums\PitchDayStatus;
use App\Enums\ProjectCategory;
use App\Enums\ProjectMemberRole;
use App\Enums\ProjectStatus;
use App\Enums\ReviewCriterion;
use App\Enums\ReviewRecommendation;
use App\Enums\StageSubmissionStatus;
use App\Models\LeanCanvas;
use App\Models\MfiFeedback;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\ProjectVote;
use App\Settings\ProjectSettings;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * Phase 7 foundation (contract §2–§4): schema, settings, enums (transition table, stages) and models (relations,
 * scopes, averages, canvas blocks).
 */

it('creates the thirteen tables with their columns', function (): void {
    $tables = [
        'projects' => ['uuid', 'institution_id', 'lead_id', 'title', 'summary', 'problem', 'target_community', 'solution', 'category', 'budget_estimate', 'duration_months', 'required_support', 'status', 'submitted_at', 'decided_at', 'decided_by', 'decision_note', 'is_public', 'voting_starts_at', 'voting_ends_at', 'completed_at', 'deleted_at'],
        'cause_project' => ['cause_id', 'project_id'],
        'project_members' => ['project_id', 'user_id', 'role', 'joined_at'],
        'project_reviews' => ['uuid', 'project_id', 'reviewer_id', 'assigned_by', 'scores', 'total', 'recommendation', 'public_comment', 'private_comment', 'submitted_at'],
        'project_votes' => ['project_id', 'user_id', 'created_at'],
        'mfi_journeys' => ['uuid', 'institution_id', 'user_id', 'mentor_id', 'project_id', 'venture_name', 'tagline', 'stage', 'is_social_enterprise', 'is_public', 'launched_at', 'deleted_at'],
        'lean_canvases' => ['mfi_journey_id', 'version', ...LeanCanvas::BLOCKS, 'author_id', 'created_at'],
        'mfi_stage_submissions' => ['uuid', 'mfi_journey_id', 'stage', 'notes', 'status', 'reviewed_by', 'reviewed_at', 'review_note'],
        'mfi_feedback' => ['uuid', 'mfi_journey_id', 'author_id', 'lean_canvas_id', 'body'],
        'pitch_days' => ['uuid', 'institution_id', 'event_id', 'title', 'description', 'held_on', 'status', 'winners_count', 'closed_at', 'deleted_at'],
        'pitch_day_jurors' => ['pitch_day_id', 'user_id', 'created_at'],
        'pitch_entries' => ['uuid', 'pitch_day_id', 'mfi_journey_id', 'average_score', 'rank', 'is_winner'],
        'pitch_scores' => ['pitch_entry_id', 'juror_id', 'scores', 'total', 'comment'],
    ];

    foreach ($tables as $table => $columns) {
        expect(Schema::hasColumns($table, $columns))->toBeTrue("Table [{$table}] misses columns.");
    }

    expect(Schema::hasColumn('project_votes', 'updated_at'))->toBeFalse()
        ->and(Schema::hasColumn('lean_canvases', 'updated_at'))->toBeFalse();
});

it('seeds the project settings with the contract defaults', function (): void {
    $settings = app(ProjectSettings::class);

    expect($settings->max_team_size)->toBe(6)
        ->and($settings->rubric_weights)->toEqual(['relevance' => 20, 'feasibility' => 20, 'impact' => 25, 'innovation' => 15, 'sustainability' => 20])
        ->and($settings->voting_enabled)->toBeTrue()
        ->and($settings->attachment_max_kb)->toBe(10240)
        ->and(config('asr.projects.voting_max_days'))->toBe(30)
        ->and(config('asr.incubator.evidence_max_files'))->toBe(3);
});

it('allows exactly the transitions of the contract table', function (): void {
    $allowed = [
        'draft' => ['submitted'],
        'submitted' => ['draft', 'under_review'],
        'under_review' => ['needs_changes', 'accepted', 'rejected'],
        'needs_changes' => ['submitted', 'under_review'],
        'accepted' => ['in_progress'],
        'in_progress' => ['completed'],
        'completed' => [],
        'rejected' => [],
    ];

    foreach (ProjectStatus::cases() as $from) {
        foreach (ProjectStatus::cases() as $to) {
            expect($from->canTransitionTo($to))->toBe(
                in_array($to->value, $allowed[$from->value], true),
                "{$from->value} → {$to->value}",
            );
        }
    }

    $values = fn (callable $filter): array => array_values(array_map(
        fn (ProjectStatus $status): string => $status->value,
        array_filter(ProjectStatus::cases(), $filter),
    ));

    expect($values(fn (ProjectStatus $status): bool => $status->isEditableByTeam()))->toBe(['draft', 'needs_changes'])
        ->and($values(fn (ProjectStatus $status): bool => $status->isShowcased()))->toBe(['accepted', 'in_progress', 'completed']);
});

it('walks the incubator stages in order', function (): void {
    expect(MfiStage::Idea->next())->toBe(MfiStage::Validation)
        ->and(MfiStage::Validation->next())->toBe(MfiStage::Prototype)
        ->and(MfiStage::Prototype->next())->toBe(MfiStage::Pitch)
        ->and(MfiStage::Pitch->next())->toBe(MfiStage::Launch)
        ->and(MfiStage::Launch->next())->toBeNull()
        ->and(array_map(fn (MfiStage $stage): int => $stage->position(), MfiStage::cases()))->toBe([1, 2, 3, 4, 5])
        ->and(MfiStage::Launch->isAtLeast(MfiStage::Pitch))->toBeTrue()
        ->and(MfiStage::Pitch->isAtLeast(MfiStage::Pitch))->toBeTrue()
        ->and(MfiStage::Prototype->isAtLeast(MfiStage::Pitch))->toBeFalse();
});

it('labels every new enum case in every language', function (Locale $locale): void {
    app()->setLocale($locale->value);

    $enums = [ProjectStatus::class, ProjectCategory::class, ProjectMemberRole::class, ReviewCriterion::class, ReviewRecommendation::class, MfiStage::class, StageSubmissionStatus::class, PitchDayStatus::class, PitchCriterion::class];

    foreach ($enums as $enum) {
        foreach ($enum::cases() as $case) {
            expect(Lang::has('enums.'.$enum::translationGroup().'.'.$case->value, $locale->value, false))->toBeTrue("{$enum}::{$case->name}");
        }
    }

    foreach (ReviewCriterion::cases() as $criterion) {
        expect($criterion->description())->not->toStartWith('projects.');
    }

    foreach (LeanCanvas::BLOCKS as $block) {
        expect(Lang::has("incubator.canvas.blocks.{$block}", $locale->value, false))->toBeTrue()
            ->and(Lang::has("incubator.canvas.help.{$block}", $locale->value, false))->toBeTrue();
    }

    expect(NotificationCategory::Projects->getLabel())->not->toStartWith('enums.')
        ->and(NotificationCategory::Projects->description())->not->toStartWith('notifications.')
        ->and(NotificationCategory::Projects->mailDefault())->toBeTrue()
        ->and(NotificationCategory::Projects->mailLocked())->toBeFalse();
})->with(Locale::cases());

it('relates the models and scopes the showcase and the voting window', function (): void {
    $world = ProjectWorld::create();

    CurrentInstitution::instance()->runUnrestricted(function () use ($world): void {
        $draft = $world->draft['a'];

        expect($draft->members)->toHaveCount(2)
            ->and($draft->users->pluck('id')->all())->toEqualCanonicalizing([$world->lead['a']->id, $world->member['a']->id])
            ->and($draft->lead?->is($world->lead['a']))->toBeTrue()
            ->and($draft->isLead($world->lead['a']))->toBeTrue()
            ->and($draft->isMember($world->member['a']))->toBeTrue()
            ->and($draft->isMember($world->outsider['a']))->toBeFalse()
            ->and($draft->members->firstWhere('user_id', $world->lead['a']->id)?->role)->toBe(ProjectMemberRole::Lead);

        expect(Project::query()->showcased()->pluck('id')->all())->toEqualCanonicalizing([$world->showcased['a']->id, $world->showcased['b']->id])
            ->and(Project::query()->publicShowcase()->count())->toBe(2)
            ->and(Project::query()->votingOpen()->count())->toBe(2)
            ->and($world->showcased['a']->votingIsOpen())->toBeTrue()
            ->and($world->showcased['a']->votingHasClosed())->toBeFalse();

        $closed = Project::factory()->withTeam($world->lead['a'])->completed()->votingClosed()->create();
        ProjectVote::query()->create(['project_id' => $closed->id, 'user_id' => $world->outsider['a']->id]);

        expect($closed->votingHasClosed())->toBeTrue()
            ->and(Project::query()->votingOpen()->whereKey($closed->id)->exists())->toBeFalse()
            ->and(Project::query()->publicShowcase()->whereKey($closed->id)->exists())->toBeFalse()
            ->and($closed->votes()->count())->toBe(1);

        $review = $world->review['a'];
        expect($review->project?->is($world->underReview['a']))->toBeTrue()
            ->and($review->reviewer?->is($world->reviewer['a']))->toBeTrue()
            ->and($review->isSubmitted())->toBeFalse()
            ->and(ProjectReview::query()->pending()->whereKey($review->id)->exists())->toBeTrue()
            ->and($world->underReview['a']->averageTotal())->toBeNull();

        ProjectReview::factory()->submitted()->create(['project_id' => $world->underReview['a']->id, 'reviewer_id' => $world->mentor['a']->id, 'total' => '70.00']);
        ProjectReview::factory()->submitted()->create(['project_id' => $world->underReview['a']->id, 'reviewer_id' => $world->admin['a']->id, 'total' => '85.50']);

        expect($world->underReview['a']->averageTotal())->toBe(77.75)
            ->and($world->underReview['a']->submittedReviews()->count())->toBe(2);
    });
});

it('relates journeys, canvases, submissions, feedback and pitch entries', function (): void {
    $world = ProjectWorld::create();

    CurrentInstitution::instance()->runUnrestricted(function () use ($world): void {
        $journey = $world->journey['a'];
        LeanCanvas::factory()->forJourney($journey, 2)->create(['problem' => 'مشكلة معدّلة']);
        $submission = MfiStageSubmission::factory()->create(['mfi_journey_id' => $journey->id]);
        MfiStageSubmission::factory()->approved()->create(['mfi_journey_id' => $journey->id]);
        $feedback = MfiFeedback::factory()->create(['mfi_journey_id' => $journey->id, 'author_id' => $world->mentor['a']->id, 'lean_canvas_id' => $world->canvas['a']->id]);

        $journey->refresh();

        expect($journey->student?->is($world->lead['a']))->toBeTrue()
            ->and($journey->mentor?->is($world->mentor['a']))->toBeTrue()
            ->and($journey->isOwnedBy($world->lead['a']))->toBeTrue()
            ->and($journey->isMentoredBy($world->mentor['a']))->toBeTrue()
            ->and($journey->isLaunched())->toBeFalse()
            ->and($journey->canvases->pluck('version')->all())->toBe([2, 1])
            ->and($journey->latestCanvas?->version)->toBe(2)
            ->and($journey->latestCanvas?->problem)->toBe('مشكلة معدّلة')
            ->and($journey->pendingSubmission?->is($submission))->toBeTrue()
            ->and($journey->submissions)->toHaveCount(2)
            ->and($journey->feedback->first()?->is($feedback))->toBeTrue()
            ->and($feedback->canvas?->is($world->canvas['a']))->toBeTrue()
            ->and($feedback->author?->is($world->mentor['a']))->toBeTrue()
            ->and($journey->entries)->toHaveCount(1);

        expect(array_keys($world->canvas['a']->blocks()))->toBe(LeanCanvas::BLOCKS)
            ->and($world->canvas['a']->blocks()['problem'])->toBe($world->canvas['a']->problem);

        $day = $world->pitchDay['a'];
        $second = PitchEntry::factory()->create(['pitch_day_id' => $day->id, 'rank' => 1]);
        PitchScore::factory()->create(['pitch_entry_id' => $world->entry['a']->id, 'juror_id' => $world->reviewer['a']->id]);

        expect($day->isJuror($world->reviewer['a']))->toBeTrue()
            ->and($day->isJuror($world->mentor['a']))->toBeFalse()
            ->and($day->entries->pluck('id')->all())->toBe([$second->id, $world->entry['a']->id])
            ->and($world->entry['a']->scores()->first()?->juror?->is($world->reviewer['a']))->toBeTrue()
            ->and($world->entry['a']->journey?->is($journey))->toBeTrue();
    });
});

it('keeps journeys and pitch days in their institution', function (): void {
    $world = ProjectWorld::create();

    CurrentInstitution::instance()->restrictTo($world->a->id);

    expect(Project::query()->pluck('id')->all())->toEqualCanonicalizing([$world->draft['a']->id, $world->underReview['a']->id, $world->showcased['a']->id])
        ->and(MfiJourney::query()->pluck('id')->all())->toBe([$world->journey['a']->id])
        ->and(PitchDay::query()->pluck('id')->all())->toBe([$world->pitchDay['a']->id])
        ->and($world->journey['b']->institution_id)->toBe($world->b->id);
});

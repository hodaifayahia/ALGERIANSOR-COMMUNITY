<?php

use App\Enums\NotificationCategory;
use App\Enums\ProjectStatus;
use App\Enums\ReviewRecommendation;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\User;
use App\Notifications\Projects\ProjectStatusChanged;
use App\Notifications\Projects\ReviewAssigned;
use App\Notifications\Projects\ReviewSubmitted;
use App\Settings\ProjectSettings;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\ProjectWorkflow;
use App\Support\Projects\ReviewService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * ProjectWorkflow and ReviewService (Phase 7 contract §6, ADR P7-C/E): reviewers, decision rules, start and
 * completion, the activity log and notifications; rubric drafts, submission, weights and totals.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();
    $this->workflow = app(ProjectWorkflow::class);
    $this->reviews = app(ReviewService::class);
});

function srfpAllScores(int $score = 4): array
{
    return ['relevance' => $score, 'feasibility' => $score, 'impact' => $score, 'innovation' => $score, 'sustainability' => $score];
}

describe('reviewers', function (): void {
    it('assigns active teachers of the institution, moves a submitted project under review and notifies them', function (): void {
        $world = $this->world;
        $project = Project::factory()->withTeam($world->lead['a'])->submitted()->create();

        $this->workflow->assignReviewers($world->admin['a'], $project, [$world->reviewer['a'], $world->mentor['a'], $world->reviewer['a']]);

        expect($project->fresh()->status)->toBe(ProjectStatus::UnderReview)
            ->and($project->reviews()->count())->toBe(2)
            ->and($project->activitiesAsSubject()->where('event', 'reviewers_assigned')->exists())->toBeTrue();
        Notification::assertSentTo([$world->reviewer['a'], $world->mentor['a']], ReviewAssigned::class);
        Notification::assertSentTo($world->lead['a'], ProjectStatusChanged::class, fn (ProjectStatusChanged $n): bool => $n->to === ProjectStatus::UnderReview);

        $this->workflow->assignReviewers($world->admin['a'], $project->fresh(), [$world->reviewer['a']]);
        expect($project->reviews()->count())->toBe(2);
    });

    it('refuses students, other institutions, inactive teachers and non-committee actors', function (): void {
        $world = $this->world;
        $project = $world->underReview['a'];
        $inactive = User::factory()->forInstitution($world->a)->teacher()->suspended()->create();

        foreach ([$world->outsider['a'], $world->reviewer['b'], $inactive] as $candidate) {
            expect(fn () => $this->workflow->assignReviewers($world->admin['a'], $project, [$candidate]))
                ->toThrow(ProjectsException::class, __('projects.errors.invalid_reviewer'));
        }

        expect(fn () => $this->workflow->assignReviewers($world->admin['b'], $project, [$world->mentor['a']]))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->workflow->assignReviewers($world->reviewer['a'], $project, [$world->mentor['a']]))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->workflow->assignReviewers($world->admin['a'], $world->draft['a'], [$world->mentor['a']]))->toThrow(AuthorizationException::class);

        $this->workflow->assignReviewers($world->national, $project, [$world->mentor['a']]);
        expect($project->reviews()->count())->toBe(2);
    });

    it('unassigns pending reviews only', function (): void {
        $world = $this->world;
        $submitted = ProjectReview::factory()->submitted()->create(['project_id' => $world->underReview['a']->id, 'reviewer_id' => $world->mentor['a']->id]);

        expect(fn () => $this->workflow->unassignReviewer($world->admin['a'], $submitted))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->workflow->unassignReviewer($world->admin['b'], $world->review['a']))->toThrow(AuthorizationException::class);

        $this->workflow->unassignReviewer($world->admin['a'], $world->review['a']);
        expect(ProjectReview::query()->find($world->review['a']->id))->toBeNull();
    });
});

describe('decisions and transitions', function (): void {
    it('needs a submitted review to accept or reject and a note to request changes or reject', function (): void {
        $world = $this->world;
        $project = $world->underReview['a'];

        expect(fn () => $this->workflow->decide($world->admin['a'], $project, ProjectStatus::Accepted, null))
            ->toThrow(ProjectsException::class, __('projects.errors.review_required'))
            ->and(fn () => $this->workflow->decide($world->admin['a'], $project, ProjectStatus::Rejected, 'خارج النطاق'))
            ->toThrow(ProjectsException::class)
            ->and(fn () => $this->workflow->decide($world->admin['a'], $project, ProjectStatus::NeedsChanges, '  '))
            ->toThrow(ValidationException::class)
            ->and(fn () => $this->workflow->decide($world->admin['a'], $project, ProjectStatus::Completed, 'x'))
            ->toThrow(ProjectsException::class);

        $this->workflow->decide($world->admin['a'], $project, ProjectStatus::NeedsChanges, 'وضّحوا الميزانية.');

        $project->refresh();
        expect($project->status)->toBe(ProjectStatus::NeedsChanges)
            ->and($project->decision_note)->toBe('وضّحوا الميزانية.')
            ->and($project->decided_by)->toBe($world->admin['a']->id);
        Notification::assertSentTo($world->lead['a'], ProjectStatusChanged::class, fn (ProjectStatusChanged $n): bool => $n->note === 'وضّحوا الميزانية.');
    });

    it('accepts, starts (lead or committee) and completes, logging every transition', function (): void {
        $world = $this->world;
        $project = $world->underReview['a'];
        $world->review['a']->update(['submitted_at' => now(), 'scores' => srfpAllScores(), 'total' => 80]);

        expect(fn () => $this->workflow->decide($world->admin['b'], $project, ProjectStatus::Accepted, null))->toThrow(AuthorizationException::class);

        $this->workflow->decide($world->admin['a'], $project, ProjectStatus::Accepted, null);
        expect(fn () => $this->workflow->complete($world->admin['a'], $project, null))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->workflow->start($world->outsider['a'], $project))->toThrow(AuthorizationException::class);

        $this->workflow->start($world->lead['a'], $project);
        $this->workflow->complete($world->admin['a'], $project, 'أُنجز بنجاح.');

        $project->refresh();
        expect($project->status)->toBe(ProjectStatus::Completed)
            ->and($project->completed_at)->not->toBeNull()
            ->and($project->activitiesAsSubject()->where('event', 'status_changed')->pluck('properties')->map(fn ($p) => $p['to'])->all())
            ->toBe(['accepted', 'in_progress', 'completed']);

        expect(fn () => $this->workflow->decide($world->admin['a'], $project, ProjectStatus::Rejected, 'x'))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->workflow->transition($world->admin['a'], $project, ProjectStatus::Draft))->toThrow(ProjectsException::class);
    });

    it('rejects with a note and nothing leaves rejected', function (): void {
        $world = $this->world;
        $project = $world->underReview['a'];
        $world->review['a']->update(['submitted_at' => now()]);

        $this->workflow->decide($world->admin['a'], $project, ProjectStatus::Rejected, 'خارج نطاق البرنامج.');

        expect($project->fresh()->status)->toBe(ProjectStatus::Rejected);

        foreach (ProjectStatus::cases() as $target) {
            expect(fn () => $this->workflow->transition($world->admin['a'], $project->fresh(), $target))->toThrow(ProjectsException::class);
        }
    });
});

describe('rubric reviews', function (): void {
    it('saves drafts with partial scores and submits with every criterion and a recommendation', function (): void {
        $world = $this->world;
        $review = $world->review['a'];

        $this->reviews->save($world->reviewer['a'], $review, ['relevance' => 5], null, 'تعليق', 'خاص', false);
        expect($review->fresh()->scores)->toBe(['relevance' => 5])
            ->and($review->fresh()->total)->toBeNull()
            ->and($review->fresh()->isSubmitted())->toBeFalse();

        expect(fn () => $this->reviews->save($world->reviewer['a'], $review, ['relevance' => 5], ReviewRecommendation::Accept, null, null, true))
            ->toThrow(ProjectsException::class, __('projects.errors.invalid_scores'))
            ->and(fn () => $this->reviews->save($world->reviewer['a'], $review, srfpAllScores(), null, null, null, true))
            ->toThrow(ProjectsException::class, __('projects.errors.recommendation_required'))
            ->and(fn () => $this->reviews->save($world->reviewer['a'], $review, ['relevance' => 6], null, null, null, false))
            ->toThrow(ProjectsException::class)
            ->and(fn () => $this->reviews->save($world->mentor['a'], $review, srfpAllScores(), null, null, null, false))
            ->toThrow(AuthorizationException::class);

        $this->reviews->save($world->reviewer['a'], $review, [...srfpAllScores(3), 'relevance' => 5], ReviewRecommendation::Revise, 'عام', 'خاص', true);

        $review->refresh();
        expect($review->isSubmitted())->toBeTrue()
            ->and((float) $review->total)->toBe(68.0)
            ->and($review->recommendation)->toBe(ReviewRecommendation::Revise);
        Notification::assertSentTo($world->admin['a'], ReviewSubmitted::class, fn (ReviewSubmitted $n): bool => $n::category() === NotificationCategory::Projects);

        expect(fn () => $this->reviews->save($world->reviewer['a'], $review, srfpAllScores(), ReviewRecommendation::Accept, null, null, false))
            ->toThrow(ProjectsException::class, __('projects.errors.review_submitted'));
    });

    it('ignores criteria with weight 0 in the scores and the total', function (): void {
        $world = $this->world;
        $settings = app(ProjectSettings::class);
        $settings->rubric_weights = ['relevance' => 50, 'feasibility' => 50, 'impact' => 0, 'innovation' => 0, 'sustainability' => 0];
        $settings->save();

        $this->reviews->save($world->reviewer['a'], $world->review['a'], ['relevance' => 5, 'feasibility' => 3, 'impact' => 1], ReviewRecommendation::Accept, null, null, true);

        $review = $world->review['a']->fresh();
        expect($review->scores)->toBe(['relevance' => 5, 'feasibility' => 3])
            ->and((float) $review->total)->toBe(80.0);
    });

    it('lists a reviewer\'s assignments of their institution, pending first', function (): void {
        $world = $this->world;
        $done = ProjectReview::factory()->submitted()->create([
            'project_id' => Project::factory()->withTeam($world->lead['a'])->accepted()->create()->id,
            'reviewer_id' => $world->reviewer['a']->id,
        ]);

        $this->actingAs($world->reviewer['a']);

        expect($this->reviews->assignedTo($world->reviewer['a'])->pluck('id')->all())->toBe([$world->review['a']->id, $done->id])
            ->and($this->reviews->assignedTo($world->reviewer['b'])->count())->toBe(0);
    });
});

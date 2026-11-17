<?php

namespace App\Support\Projects;

use App\Enums\ReviewRecommendation;
use App\Models\ProjectReview;
use App\Models\User;
use App\Notifications\Projects\ReviewSubmitted;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Rubric reviews (Phase 7 contract §6, ADR P7-E): the reviewer saves a draft (any scored criteria) or submits (every
 * active criterion 1–5 + a recommendation). The weighted total /100 comes from RubricScorer once every active
 * criterion is scored. A submitted review is final until a resubmission reopens it (P7-D); the committee is notified.
 */
final class ReviewService
{
    public function __construct(private RubricScorer $scorer) {}

    /**
     * @param  array<string, int>  $scores
     *
     * @throws ProjectsException
     */
    public function save(
        User $reviewer,
        ProjectReview $review,
        array $scores,
        ?ReviewRecommendation $recommendation,
        ?string $publicComment,
        ?string $privateComment,
        bool $submit,
    ): ProjectReview {
        Gate::forUser($reviewer)->authorize('update', $review);

        if ($review->isSubmitted()) {
            throw new ProjectsException(__('projects.errors.review_submitted'));
        }

        $kept = [];

        foreach ($this->scorer->activeCriteria() as $criterion) {
            $score = $scores[$criterion->value] ?? null;

            if ($score === null || $score === '') {
                continue;
            }

            if (is_string($score) && ctype_digit($score)) {
                $score = (int) $score;
            }

            if (! is_int($score) || $score < 1 || $score > 5) {
                throw new ProjectsException(__('projects.errors.invalid_scores'));
            }

            $kept[$criterion->value] = $score;
        }

        $complete = count($kept) === count($this->scorer->activeCriteria());

        if ($submit && (! $complete || $recommendation === null)) {
            throw new ProjectsException(__($complete ? 'projects.errors.recommendation_required' : 'projects.errors.invalid_scores'));
        }

        $submitted = DB::transaction(function () use ($review, $kept, $complete, $recommendation, $publicComment, $privateComment, $submit): bool {
            $locked = ProjectReview::query()->whereKey($review->getKey())->lockForUpdate()->first();

            if ($locked === null || $locked->isSubmitted()) {
                throw new ProjectsException(__('projects.errors.review_submitted'));
            }

            $locked->forceFill([
                'scores' => $kept === [] ? null : $kept,
                'total' => $complete ? $this->scorer->projectTotal($kept) : null,
                'recommendation' => $recommendation,
                'public_comment' => self::comment($publicComment),
                'private_comment' => self::comment($privateComment),
                'submitted_at' => $submit ? now() : null,
            ])->save();

            $review->setRawAttributes($locked->getAttributes(), true);

            return $submit;
        });

        if ($submitted) {
            $project = $review->project;

            if ($project !== null) {
                app(ProjectCommittee::class)
                    ->for((int) $project->institution_id, 'Update:Project')
                    ->where('users.id', '!=', $reviewer->getKey())
                    ->get()
                    ->each(fn (User $member) => $member->notify(new ReviewSubmitted($review, $reviewer)));
            }
        }

        return $review;
    }

    /**
     * The reviewer's assignments on projects of their institution, pending first then newest.
     *
     * @return Builder<ProjectReview>
     */
    public function assignedTo(User $reviewer): Builder
    {
        return ProjectReview::query()
            ->where('reviewer_id', $reviewer->getKey())
            ->whereHas('project', fn (Builder $query) => $query->where('institution_id', $reviewer->institution_id))
            ->orderByRaw('case when submitted_at is null then 0 else 1 end')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    private static function comment(?string $comment): ?string
    {
        $comment = Str::limit(trim((string) $comment), (int) config('asr.projects.text_max', 5000), '');

        return $comment === '' ? null : $comment;
    }
}

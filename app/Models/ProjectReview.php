<?php

namespace App\Models;

use App\Enums\ReviewRecommendation;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\ProjectReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A teacher's rubric review of an SRFP project (Phase 7 contract §4, ADR P7-E): scores 1–5 per criterion, weighted
 * total /100, recommendation, public comment (team) and private comment (committee). Draft until submitted.
 *
 * @property int $id
 * @property string $uuid
 * @property int $project_id
 * @property int|null $reviewer_id
 * @property int|null $assigned_by
 * @property array<string, int>|null $scores
 * @property string|null $total
 * @property ReviewRecommendation|null $recommendation
 * @property string|null $public_comment
 * @property string|null $private_comment
 * @property Carbon|null $submitted_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Project|null $project
 * @property-read User|null $reviewer
 * @property-read User|null $assigner
 */
#[Fillable([
    'project_id',
    'reviewer_id',
    'assigned_by',
    'scores',
    'total',
    'recommendation',
    'public_comment',
    'private_comment',
    'submitted_at',
])]
class ProjectReview extends Model
{
    /** @use HasFactory<ProjectReviewFactory> */
    use HasFactory, HasPublicUuid;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'project_id' => 'integer',
            'reviewer_id' => 'integer',
            'assigned_by' => 'integer',
            'scores' => 'array',
            'total' => 'decimal:2',
            'recommendation' => ReviewRecommendation::class,
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @param  Builder<ProjectReview>  $query
     */
    #[Scope]
    protected function submitted(Builder $query): void
    {
        $query->whereNotNull($query->qualifyColumn('submitted_at'));
    }

    /**
     * @param  Builder<ProjectReview>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull($query->qualifyColumn('submitted_at'));
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    public function isReviewer(User $user): bool
    {
        return $this->reviewer_id !== null && $this->reviewer_id === (int) $user->getKey();
    }
}

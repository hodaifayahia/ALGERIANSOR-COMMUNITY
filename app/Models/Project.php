<?php

namespace App\Models;

use App\Enums\ProjectCategory;
use App\Enums\ProjectStatus;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * An SRFP social-responsibility project (Phase 7 contract §4): drafted by a student lead with a team, reviewed with a
 * rubric, decided by the committee, then showcased (support voting, public page with consent).
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int|null $lead_id
 * @property string $title
 * @property string $summary
 * @property string|null $problem
 * @property string|null $target_community
 * @property string|null $solution
 * @property ProjectCategory $category
 * @property string|null $budget_estimate
 * @property int|null $duration_months
 * @property string|null $required_support
 * @property ProjectStatus $status
 * @property Carbon|null $submitted_at
 * @property Carbon|null $decided_at
 * @property int|null $decided_by
 * @property string|null $decision_note
 * @property bool $is_public
 * @property Carbon|null $voting_starts_at
 * @property Carbon|null $voting_ends_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property int|null $members_count
 * @property int|null $votes_count
 * @property-read User|null $lead
 * @property-read User|null $decider
 * @property-read Collection<int, ProjectMember> $members
 * @property-read Collection<int, User> $users
 * @property-read Collection<int, Cause> $causes
 * @property-read Collection<int, ProjectReview> $reviews
 * @property-read Collection<int, ProjectReview> $submittedReviews
 * @property-read Collection<int, ProjectVote> $votes
 * @property-read Collection<int, MfiJourney> $journeys
 */
#[Fillable([
    'institution_id',
    'lead_id',
    'title',
    'summary',
    'problem',
    'target_community',
    'solution',
    'category',
    'budget_estimate',
    'duration_months',
    'required_support',
    'status',
    'submitted_at',
    'decided_at',
    'decided_by',
    'decision_note',
    'is_public',
    'voting_starts_at',
    'voting_ends_at',
    'completed_at',
])]
class Project extends Model implements HasMedia
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, InteractsWithMedia, LogsActivity, SoftDeletes;

    public const string ATTACHMENTS_COLLECTION = 'attachments';

    /**
     * MIME types of the extensions accepted for private files (projects and incubator evidence).
     *
     * @var array<string, list<string>>
     */
    private const array MIME_TYPES_BY_EXTENSION = [
        'pdf' => ['application/pdf'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        'jpeg' => ['image/jpeg'],
        'jpg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
    ];

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'is_public' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'lead_id' => 'integer',
            'category' => ProjectCategory::class,
            'budget_estimate' => 'decimal:2',
            'duration_months' => 'integer',
            'status' => ProjectStatus::class,
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
            'decided_by' => 'integer',
            'is_public' => 'boolean',
            'voting_starts_at' => 'datetime',
            'voting_ends_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * MIME types for a list of extensions (e.g. `asr.projects.attachment_mimes`).
     *
     * @param  iterable<mixed>  $extensions
     * @return list<string>
     */
    public static function mimeTypesFor(iterable $extensions): array
    {
        $mimes = [];

        foreach ($extensions as $extension) {
            foreach (self::MIME_TYPES_BY_EXTENSION[strtolower((string) $extension)] ?? [] as $mime) {
                $mimes[] = $mime;
            }
        }

        return array_values(array_unique($mimes));
    }

    /**
     * @return list<string>
     */
    public static function attachmentMimeTypes(): array
    {
        return self::mimeTypesFor((array) config('asr.projects.attachment_mimes', []));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function lead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return HasMany<ProjectMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class)->orderBy('joined_at')->orderBy('id');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withoutGlobalScope(InstitutionScope::class)
            ->withPivot(['role', 'joined_at'])
            ->withTimestamps();
    }

    /**
     * @return BelongsToMany<Cause, $this>
     */
    public function causes(): BelongsToMany
    {
        return $this->belongsToMany(Cause::class, 'cause_project');
    }

    /**
     * @return HasMany<ProjectReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProjectReview::class);
    }

    /**
     * @return HasMany<ProjectReview, $this>
     */
    public function submittedReviews(): HasMany
    {
        return $this->hasMany(ProjectReview::class)->whereNotNull('submitted_at');
    }

    /**
     * @return HasMany<ProjectVote, $this>
     */
    public function votes(): HasMany
    {
        return $this->hasMany(ProjectVote::class);
    }

    /**
     * @return HasMany<MfiJourney, $this>
     */
    public function journeys(): HasMany
    {
        return $this->hasMany(MfiJourney::class);
    }

    /**
     * Accepted, in progress or completed.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function showcased(Builder $query): void
    {
        $query->whereIn($query->qualifyColumn('status'), array_map(
            fn (ProjectStatus $status): string => $status->value,
            ProjectStatus::showcasedCases(),
        ));
    }

    /**
     * Showcased projects whose lead consented to the public page (ADR P7-G).
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function publicShowcase(Builder $query): void
    {
        $query->showcased()->where($query->qualifyColumn('is_public'), true);
    }

    /**
     * Projects whose voting window is open now.
     *
     * @param  Builder<Project>  $query
     */
    #[Scope]
    protected function votingOpen(Builder $query): void
    {
        $now = now();

        $query->whereNotNull($query->qualifyColumn('voting_starts_at'))
            ->where($query->qualifyColumn('voting_starts_at'), '<=', $now)
            ->where($query->qualifyColumn('voting_ends_at'), '>', $now);
    }

    public function isLead(User $user): bool
    {
        return $this->lead_id !== null && $this->lead_id === (int) $user->getKey();
    }

    public function isMember(User $user): bool
    {
        if ($this->relationLoaded('members')) {
            return $this->members->contains('user_id', (int) $user->getKey());
        }

        return $this->members()->where('user_id', $user->getKey())->exists();
    }

    public function votingIsOpen(): bool
    {
        return $this->voting_starts_at !== null
            && $this->voting_ends_at !== null
            && $this->voting_starts_at->lte(now())
            && $this->voting_ends_at->gt(now());
    }

    public function votingHasClosed(): bool
    {
        return $this->voting_starts_at !== null
            && $this->voting_ends_at !== null
            && $this->voting_ends_at->lte(now());
    }

    /**
     * Mean of the submitted reviews' totals, two decimals, or null without a submitted review.
     */
    public function averageTotal(): ?float
    {
        $average = $this->submittedReviews()->whereNotNull('total')->avg('total');

        return $average === null ? null : round((float) $average, 2);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::ATTACHMENTS_COLLECTION)
            ->useDisk('local')
            ->acceptsMimeTypes(self::attachmentMimeTypes());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'status', 'is_public', 'voting_starts_at', 'voting_ends_at'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }
}

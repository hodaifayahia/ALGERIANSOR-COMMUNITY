<?php

namespace App\Models;

use App\Enums\MfiStage;
use App\Enums\StageSubmissionStatus;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\MfiJourneyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A student's MFI incubator journey (Phase 7 contract §4): one per student, from idea to launch, with a versioned Lean
 * Canvas, stage submissions approved by the mentor or the committee, mentor feedback and pitch-day entries.
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int $user_id
 * @property int|null $mentor_id
 * @property int|null $project_id
 * @property string|null $venture_name
 * @property string|null $tagline
 * @property MfiStage $stage
 * @property bool $is_social_enterprise
 * @property bool $is_public
 * @property Carbon|null $launched_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read User|null $student
 * @property-read User|null $mentor
 * @property-read Project|null $project
 * @property-read Collection<int, LeanCanvas> $canvases
 * @property-read LeanCanvas|null $latestCanvas
 * @property-read Collection<int, MfiStageSubmission> $submissions
 * @property-read MfiStageSubmission|null $pendingSubmission
 * @property-read Collection<int, MfiFeedback> $feedback
 * @property-read Collection<int, PitchEntry> $entries
 */
#[Fillable([
    'institution_id',
    'user_id',
    'mentor_id',
    'project_id',
    'venture_name',
    'tagline',
    'stage',
    'is_social_enterprise',
    'is_public',
    'launched_at',
])]
class MfiJourney extends Model
{
    /** @use HasFactory<MfiJourneyFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid, SoftDeletes;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stage' => 'idea',
        'is_social_enterprise' => false,
        'is_public' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'user_id' => 'integer',
            'mentor_id' => 'integer',
            'project_id' => 'integer',
            'stage' => MfiStage::class,
            'is_social_enterprise' => 'boolean',
            'is_public' => 'boolean',
            'launched_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasMany<LeanCanvas, $this>
     */
    public function canvases(): HasMany
    {
        return $this->hasMany(LeanCanvas::class)->orderByDesc('version');
    }

    /**
     * @return HasOne<LeanCanvas, $this>
     */
    public function latestCanvas(): HasOne
    {
        return $this->hasOne(LeanCanvas::class)->latestOfMany('version');
    }

    /**
     * @return HasMany<MfiStageSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(MfiStageSubmission::class)->latest()->orderByDesc('id');
    }

    /**
     * @return HasOne<MfiStageSubmission, $this>
     */
    public function pendingSubmission(): HasOne
    {
        return $this->hasOne(MfiStageSubmission::class)->where('status', StageSubmissionStatus::Pending->value);
    }

    /**
     * @return HasMany<MfiFeedback, $this>
     */
    public function feedback(): HasMany
    {
        return $this->hasMany(MfiFeedback::class)->latest()->orderByDesc('id');
    }

    /**
     * @return HasMany<PitchEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(PitchEntry::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->user_id === (int) $user->getKey();
    }

    public function isMentoredBy(User $user): bool
    {
        return $this->mentor_id !== null && $this->mentor_id === (int) $user->getKey();
    }

    public function isLaunched(): bool
    {
        return $this->launched_at !== null;
    }
}

<?php

namespace App\Models;

use App\Enums\MfiStage;
use App\Enums\StageSubmissionStatus;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\MfiStageSubmissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A student's request to complete the current MFI stage (Phase 7 contract §4): notes and optional private evidence
 * files, approved or returned by the mentor or the committee.
 *
 * @property int $id
 * @property string $uuid
 * @property int $mfi_journey_id
 * @property MfiStage $stage
 * @property string $notes
 * @property StageSubmissionStatus $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MfiJourney|null $journey
 * @property-read User|null $reviewer
 */
#[Fillable(['mfi_journey_id', 'stage', 'notes', 'status', 'reviewed_by', 'reviewed_at', 'review_note'])]
class MfiStageSubmission extends Model implements HasMedia
{
    /** @use HasFactory<MfiStageSubmissionFactory> */
    use HasFactory, HasPublicUuid, InteractsWithMedia;

    public const string EVIDENCE_COLLECTION = 'evidence';

    /**
     * Mirrors the database default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mfi_journey_id' => 'integer',
            'stage' => MfiStage::class,
            'status' => StageSubmissionStatus::class,
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public static function evidenceMimeTypes(): array
    {
        return Project::mimeTypesFor((array) config('asr.incubator.evidence_mimes', []));
    }

    /**
     * @return BelongsTo<MfiJourney, $this>
     */
    public function journey(): BelongsTo
    {
        return $this->belongsTo(MfiJourney::class, 'mfi_journey_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    public function isPending(): bool
    {
        return $this->status === StageSubmissionStatus::Pending;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection(self::EVIDENCE_COLLECTION)
            ->useDisk('local')
            ->acceptsMimeTypes(self::evidenceMimeTypes());
    }
}

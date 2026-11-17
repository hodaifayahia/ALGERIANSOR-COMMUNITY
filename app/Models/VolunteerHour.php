<?php

namespace App\Models;

use App\Enums\HoursStatus;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\VolunteerHourFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Hours a volunteer logged for an initiative (ADR P56-L): pending until the supervisor approves or rejects them;
 * approved hours are final. Its institution is its initiative's.
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int $initiative_id
 * @property int $user_id
 * @property int|null $initiative_session_id
 * @property Carbon $worked_on
 * @property string $hours
 * @property string $description
 * @property HoursStatus $status
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Initiative|null $initiative
 * @property-read User|null $user
 * @property-read InitiativeSession|null $session
 * @property-read User|null $reviewer
 */
#[Fillable([
    'institution_id',
    'initiative_id',
    'user_id',
    'initiative_session_id',
    'worked_on',
    'hours',
    'description',
    'status',
    'reviewed_by',
    'reviewed_at',
    'review_note',
])]
class VolunteerHour extends Model
{
    /** @use HasFactory<VolunteerHourFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid;

    /**
     * Mirrors the database default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected static function booted(): void
    {
        static::creating(function (VolunteerHour $hour): void {
            if ($hour->getAttribute('institution_id') === null && $hour->initiative_id !== null) {
                $institutionId = Initiative::withoutInstitutionScope()->withTrashed()->whereKey($hour->initiative_id)->value('institution_id');

                if ($institutionId !== null) {
                    $hour->setAttribute('institution_id', (int) $institutionId);
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'initiative_id' => 'integer',
            'user_id' => 'integer',
            'initiative_session_id' => 'integer',
            'worked_on' => 'date',
            'hours' => 'decimal:2',
            'status' => HoursStatus::class,
            'reviewed_by' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Initiative, $this>
     */
    public function initiative(): BelongsTo
    {
        return $this->belongsTo(Initiative::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<InitiativeSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(InitiativeSession::class, 'initiative_session_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @param  Builder<VolunteerHour>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), HoursStatus::Pending->value);
    }

    /**
     * @param  Builder<VolunteerHour>  $query
     */
    #[Scope]
    protected function approved(Builder $query): void
    {
        $query->where($query->qualifyColumn('status'), HoursStatus::Approved->value);
    }

    public function isPending(): bool
    {
        return $this->status === HoursStatus::Pending;
    }
}

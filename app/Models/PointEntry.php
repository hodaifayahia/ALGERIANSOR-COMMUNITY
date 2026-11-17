<?php

namespace App\Models;

use App\Enums\LeaderboardPeriod;
use App\Enums\PointSource;
use App\Models\Concerns\BelongsToInstitution;
use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\PointEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One row of the append-only points ledger (Phase 8 contract §4, ADR P8-H): automatic rows are unique per (user,
 * source, subject); manual rows carry a reason and the administrator. Institution-scoped (the member's institution).
 *
 * @property int $id
 * @property string $uuid
 * @property int $institution_id
 * @property int $user_id
 * @property PointSource $source
 * @property int $points
 * @property string $quantity
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string|null $reason
 * @property int|null $awarded_by
 * @property Carbon|null $created_at
 * @property-read User|null $user
 * @property-read Model|null $subject
 * @property-read User|null $awarder
 */
#[Fillable([
    'institution_id',
    'user_id',
    'source',
    'points',
    'quantity',
    'subject_type',
    'subject_id',
    'reason',
    'awarded_by',
])]
class PointEntry extends Model
{
    /** @use HasFactory<PointEntryFactory> */
    use BelongsToInstitution, HasFactory, HasPublicUuid;

    public const null UPDATED_AT = null;

    /**
     * Mirrors the database defaults.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'quantity' => '1.00',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'institution_id' => 'integer',
            'user_id' => 'integer',
            'source' => PointSource::class,
            'points' => 'integer',
            'quantity' => 'decimal:2',
            'subject_id' => 'integer',
            'awarded_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * The event, initiative, project or comment the points were earned for (class names, no morph map).
     *
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function awarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'awarded_by')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @param  Builder<PointEntry>  $query
     */
    #[Scope]
    protected function forPeriod(Builder $query, LeaderboardPeriod $period): void
    {
        $since = $period->since();

        if ($since !== null) {
            $query->where($query->qualifyColumn('created_at'), '>=', $since);
        }
    }

    /**
     * @param  Builder<PointEntry>  $query
     */
    #[Scope]
    protected function automatic(Builder $query): void
    {
        $query->where($query->qualifyColumn('source'), '!=', PointSource::Manual->value);
    }
}

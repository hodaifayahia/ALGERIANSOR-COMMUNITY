<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use Database\Factories\PitchEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An MFI journey pitching on a pitch day (Phase 7 contract §4): average score, rank and winner flag set on close.
 *
 * @property int $id
 * @property string $uuid
 * @property int $pitch_day_id
 * @property int $mfi_journey_id
 * @property string|null $average_score
 * @property int|null $rank
 * @property bool $is_winner
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int|null $scores_count
 * @property-read PitchDay|null $pitchDay
 * @property-read MfiJourney|null $journey
 * @property-read Collection<int, PitchScore> $scores
 */
#[Fillable(['pitch_day_id', 'mfi_journey_id', 'average_score', 'rank', 'is_winner'])]
class PitchEntry extends Model
{
    /** @use HasFactory<PitchEntryFactory> */
    use HasFactory, HasPublicUuid;

    /**
     * Mirrors the database default.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_winner' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pitch_day_id' => 'integer',
            'mfi_journey_id' => 'integer',
            'average_score' => 'decimal:2',
            'rank' => 'integer',
            'is_winner' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<PitchDay, $this>
     */
    public function pitchDay(): BelongsTo
    {
        return $this->belongsTo(PitchDay::class);
    }

    /**
     * @return BelongsTo<MfiJourney, $this>
     */
    public function journey(): BelongsTo
    {
        return $this->belongsTo(MfiJourney::class, 'mfi_journey_id');
    }

    /**
     * @return HasMany<PitchScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(PitchScore::class);
    }
}

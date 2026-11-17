<?php

namespace App\Models;

use App\Models\Scopes\InstitutionScope;
use Database\Factories\PitchScoreFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A juror's score of a pitch entry (Phase 7 contract §4): 1–5 per PitchCriterion, total /100, comment.
 *
 * @property int $id
 * @property int $pitch_entry_id
 * @property int $juror_id
 * @property array<string, int> $scores
 * @property string $total
 * @property string|null $comment
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PitchEntry|null $entry
 * @property-read User|null $juror
 */
#[Fillable(['pitch_entry_id', 'juror_id', 'scores', 'total', 'comment'])]
class PitchScore extends Model
{
    /** @use HasFactory<PitchScoreFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'pitch_entry_id' => 'integer',
            'juror_id' => 'integer',
            'scores' => 'array',
            'total' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<PitchEntry, $this>
     */
    public function entry(): BelongsTo
    {
        return $this->belongsTo(PitchEntry::class, 'pitch_entry_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function juror(): BelongsTo
    {
        return $this->belongsTo(User::class, 'juror_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }
}

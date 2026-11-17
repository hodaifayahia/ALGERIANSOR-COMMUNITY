<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUuid;
use App\Models\Scopes\InstitutionScope;
use Database\Factories\MfiFeedbackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mentor (or committee) feedback on an MFI journey, optionally about one canvas version (Phase 7 contract §4). Kept
 * with a null author when the author's account is erased (ADR P7-H).
 *
 * @property int $id
 * @property string $uuid
 * @property int $mfi_journey_id
 * @property int|null $author_id
 * @property int|null $lean_canvas_id
 * @property string $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read MfiJourney|null $journey
 * @property-read User|null $author
 * @property-read LeanCanvas|null $canvas
 */
#[Fillable(['mfi_journey_id', 'author_id', 'lean_canvas_id', 'body'])]
class MfiFeedback extends Model
{
    /** @use HasFactory<MfiFeedbackFactory> */
    use HasFactory, HasPublicUuid;

    protected $table = 'mfi_feedback';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mfi_journey_id' => 'integer',
            'author_id' => 'integer',
            'lean_canvas_id' => 'integer',
        ];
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
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id')->withoutGlobalScope(InstitutionScope::class)->withTrashed();
    }

    /**
     * @return BelongsTo<LeanCanvas, $this>
     */
    public function canvas(): BelongsTo
    {
        return $this->belongsTo(LeanCanvas::class, 'lean_canvas_id');
    }
}

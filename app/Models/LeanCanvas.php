<?php

namespace App\Models;

use App\Models\Scopes\InstitutionScope;
use Database\Factories\LeanCanvasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One version of a journey's Lean Canvas (Phase 7 contract §4): immutable, a new version per changed save.
 *
 * @property int $id
 * @property int $mfi_journey_id
 * @property int $version
 * @property string|null $problem
 * @property string|null $customer_segments
 * @property string|null $unique_value_proposition
 * @property string|null $solution
 * @property string|null $channels
 * @property string|null $revenue_streams
 * @property string|null $cost_structure
 * @property string|null $key_metrics
 * @property string|null $unfair_advantage
 * @property int|null $author_id
 * @property Carbon|null $created_at
 * @property-read MfiJourney|null $journey
 * @property-read User|null $author
 */
#[Fillable([
    'mfi_journey_id',
    'version',
    'problem',
    'customer_segments',
    'unique_value_proposition',
    'solution',
    'channels',
    'revenue_streams',
    'cost_structure',
    'key_metrics',
    'unfair_advantage',
    'author_id',
])]
class LeanCanvas extends Model
{
    /** @use HasFactory<LeanCanvasFactory> */
    use HasFactory;

    public const null UPDATED_AT = null;

    /**
     * The nine blocks, in canvas order.
     *
     * @var list<string>
     */
    public const array BLOCKS = [
        'problem',
        'customer_segments',
        'unique_value_proposition',
        'solution',
        'channels',
        'revenue_streams',
        'cost_structure',
        'key_metrics',
        'unfair_advantage',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mfi_journey_id' => 'integer',
            'version' => 'integer',
            'author_id' => 'integer',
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
     * The nine blocks keyed by column, in canvas order.
     *
     * @return array<string, string|null>
     */
    public function blocks(): array
    {
        $blocks = [];

        foreach (self::BLOCKS as $block) {
            $value = $this->getAttribute($block);
            $blocks[$block] = is_string($value) ? $value : null;
        }

        return $blocks;
    }
}

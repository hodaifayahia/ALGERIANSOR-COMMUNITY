<?php

namespace App\Models;

use Database\Factories\InitiativeSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A dated session of a volunteering initiative (shown in the calendar of its volunteers and supervisor).
 *
 * @property int $id
 * @property int $initiative_id
 * @property string|null $title
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property string|null $location
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Initiative|null $initiative
 */
#[Fillable(['initiative_id', 'title', 'starts_at', 'ends_at', 'location'])]
class InitiativeSession extends Model
{
    /** @use HasFactory<InitiativeSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'initiative_id' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Initiative, $this>
     */
    public function initiative(): BelongsTo
    {
        return $this->belongsTo(Initiative::class);
    }
}

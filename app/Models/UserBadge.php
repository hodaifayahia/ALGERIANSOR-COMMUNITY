<?php

namespace App\Models;

use App\Models\Scopes\InstitutionScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * A badge held by a member (Phase 8 contract §4, ADR P8-I): when, by whom (null = automatic) and why.
 *
 * @property int $id
 * @property int $badge_id
 * @property int $user_id
 * @property Carbon $awarded_at
 * @property int|null $awarded_by
 * @property string|null $reason
 * @property-read Badge|null $badge
 * @property-read User|null $user
 * @property-read User|null $awarder
 */
class UserBadge extends Pivot
{
    protected $table = 'badge_user';

    public $incrementing = true;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = ['badge_id', 'user_id', 'awarded_at', 'awarded_by', 'reason'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'badge_id' => 'integer',
            'user_id' => 'integer',
            'awarded_at' => 'datetime',
            'awarded_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Badge, $this>
     */
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class)->withTrashed();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function awarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'awarded_by')->withoutGlobalScope(InstitutionScope::class);
    }
}

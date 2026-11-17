<?php

namespace App\Models;

use App\Models\Scopes\InstitutionScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member blocks another: neither can start a conversation with the other nor write in their 1:1 conversation
 * (MessagingAccess::isBlocked, either direction). Created_at only.
 *
 * @property int $id
 * @property int $blocker_id
 * @property int $blocked_id
 * @property Carbon|null $created_at
 * @property-read User|null $blocker
 * @property-read User|null $blocked
 */
#[Fillable(['blocker_id', 'blocked_id'])]
class UserBlock extends Model
{
    public const null UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'blocker_id' => 'integer',
            'blocked_id' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function blocker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocker_id')->withoutGlobalScope(InstitutionScope::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function blocked(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_id')->withoutGlobalScope(InstitutionScope::class);
    }
}

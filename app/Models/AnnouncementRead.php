<?php

namespace App\Models;

use App\Models\Scopes\InstitutionScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member opened an announcement (`read_at`) and, when required, confirmed reading it (`acknowledged_at`).
 *
 * @property int $id
 * @property int $announcement_id
 * @property int $user_id
 * @property Carbon $read_at
 * @property Carbon|null $acknowledged_at
 * @property-read Announcement|null $announcement
 * @property-read User|null $user
 */
#[Fillable(['announcement_id', 'user_id', 'read_at', 'acknowledged_at'])]
class AnnouncementRead extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'announcement_id' => 'integer',
            'user_id' => 'integer',
            'read_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Announcement, $this>
     */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }
}

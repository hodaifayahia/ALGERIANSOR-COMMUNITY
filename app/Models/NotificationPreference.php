<?php

namespace App\Models;

use App\Enums\NotificationCategory;
use App\Models\Scopes\InstitutionScope;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A member's e-mail choice for one notification category (ADR P56-G). Without a row, the category's default applies
 * (NotificationPreferences).
 *
 * @property int $id
 * @property int $user_id
 * @property NotificationCategory $category
 * @property bool $mail
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 */
#[Fillable(['user_id', 'category', 'mail'])]
class NotificationPreference extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'category' => NotificationCategory::class,
            'mail' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScope(InstitutionScope::class);
    }
}

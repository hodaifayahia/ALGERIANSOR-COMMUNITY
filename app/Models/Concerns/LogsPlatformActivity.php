<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Spatie's LogsActivity (through LogsTranslatableActivity) for platform-level models (App\Models\Contracts\PlatformLevel): every entry is national-only,
 * so `institution_id` stays null whoever acts (ADR P3-L). The Activity model's `creating` rule gives the same result
 * at save time; this hook keeps the value null before it (activitylog 5 calls `beforeActivityLogged()` on the subject).
 *
 * @phpstan-require-extends Model
 */
trait LogsPlatformActivity
{
    use LogsTranslatableActivity;

    public function beforeActivityLogged(Model $activity, string $eventName): void
    {
        $activity->setAttribute('institution_id', null);
    }
}

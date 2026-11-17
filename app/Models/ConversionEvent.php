<?php

namespace App\Models;

use App\Enums\ConversionEventType;
use App\Models\Contracts\PlatformLevel;
use Database\Factories\ConversionEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * An anonymous first-party funnel event (ADR P3-H/P3-Q): no user id, no IP address, no user agent; `visitor_id` only
 * with analytics consent. Purged after `asr.privacy.conversion_retention_days`. Not written to the activity log.
 *
 * @property int $id
 * @property ConversionEventType $event
 * @property string|null $page
 * @property string|null $locale
 * @property string|null $variant
 * @property string|null $placement
 * @property string|null $visitor_id
 * @property string|null $device
 * @property string|null $referrer_host
 * @property string|null $utm_source
 * @property string|null $utm_medium
 * @property string|null $utm_campaign
 * @property Carbon|null $created_at
 */
#[Fillable([
    'event',
    'page',
    'locale',
    'variant',
    'placement',
    'visitor_id',
    'device',
    'referrer_host',
    'utm_source',
    'utm_medium',
    'utm_campaign',
])]
class ConversionEvent extends Model implements PlatformLevel
{
    /** @use HasFactory<ConversionEventFactory> */
    use HasFactory;

    /**
     * Events are immutable: no `updated_at` column.
     */
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event' => ConversionEventType::class,
        ];
    }
}

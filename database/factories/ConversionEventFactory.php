<?php

namespace Database\Factories;

use App\Enums\ConversionEventType;
use App\Models\ConversionEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: an anonymous home page view (no visitor id: no consent).
 *
 * @extends Factory<ConversionEvent>
 */
class ConversionEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event' => ConversionEventType::PageView,
            'page' => 'home',
            'locale' => 'ar',
            'variant' => 'a',
            'placement' => null,
            'visitor_id' => null,
            'device' => 'mobile',
            'referrer_host' => null,
            'utm_source' => null,
            'utm_medium' => null,
            'utm_campaign' => null,
        ];
    }
}

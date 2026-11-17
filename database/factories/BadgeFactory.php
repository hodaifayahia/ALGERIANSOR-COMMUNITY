<?php

namespace Database\Factories;

use App\Enums\BadgeMetric;
use App\Models\Badge;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * An automatic badge (total points ≥ 100); manual() has no rule.
 *
 * @extends Factory<Badge>
 */
class BadgeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'badge_'.Str::lower(Str::random(8)),
            'name' => ['ar' => 'المشارك المتميز', 'fr' => 'Participant remarquable', 'en' => 'Outstanding participant'],
            'description' => ['ar' => 'تُمنح لمن جمع مئة نقطة.'],
            'icon' => 'OutlinedStar',
            'color' => 'primary',
            'metric' => BadgeMetric::TotalPoints,
            'threshold' => 100,
            'is_active' => true,
            'sort_order' => 0,
        ];
    }

    public function manual(): static
    {
        return $this->state(fn (array $attributes): array => ['metric' => null, 'threshold' => null]);
    }

    public function rule(BadgeMetric $metric, int $threshold): static
    {
        return $this->state(fn (array $attributes): array => ['metric' => $metric, 'threshold' => $threshold]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => ['is_active' => false]);
    }
}

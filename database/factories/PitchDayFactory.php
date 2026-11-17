<?php

namespace Database\Factories;

use App\Enums\PitchDayStatus;
use App\Models\Institution;
use App\Models\PitchDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PitchDay>
 */
class PitchDayFactory extends Factory
{
    /**
     * A draft pitch day of the primary institution next week.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'institution_id' => fn (): int => Institution::primaryId(),
            'event_id' => null,
            'title' => 'يوم العرض والتحكيم',
            'description' => 'يعرض الطلبة مشاريعهم الريادية أمام لجنة تحكيم من الأساتذة.',
            'held_on' => now()->addWeek()->toDateString(),
            'status' => PitchDayStatus::Draft,
            'winners_count' => 3,
            'closed_at' => null,
        ];
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => ['institution_id' => $institution->getKey()]);
    }

    public function scoring(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PitchDayStatus::Scoring,
            'held_on' => now()->toDateString(),
        ]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PitchDayStatus::Closed,
            'held_on' => now()->subWeek()->toDateString(),
            'closed_at' => now()->subWeek(),
        ]);
    }
}

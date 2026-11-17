<?php

namespace Database\Factories;

use App\Enums\VolunteerStatus;
use App\Models\InitiativeVolunteer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass `initiative_id` and `user_id`.
 *
 * @extends Factory<InitiativeVolunteer>
 */
class InitiativeVolunteerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => VolunteerStatus::Active,
            'joined_at' => now(),
            'removed_by' => null,
        ];
    }

    public function withdrawn(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => VolunteerStatus::Withdrawn]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\EventRegistration;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass `event_id` and `user_id`; the ticket code is generated on creation.
 *
 * @extends Factory<EventRegistration>
 */
class EventRegistrationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => RegistrationStatus::Registered,
            'checked_in_at' => null,
            'checked_in_by' => null,
            'cancelled_at' => null,
        ];
    }

    public function waitlisted(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => RegistrationStatus::Waitlisted]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => RegistrationStatus::Cancelled, 'cancelled_at' => now()]);
    }

    public function checkedIn(): static
    {
        return $this->state(fn (array $attributes): array => ['checked_in_at' => now()]);
    }
}

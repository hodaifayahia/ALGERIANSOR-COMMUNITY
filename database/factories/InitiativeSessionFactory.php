<?php

namespace Database\Factories;

use App\Models\InitiativeSession;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass `initiative_id`.
 *
 * @extends Factory<InitiativeSession>
 */
class InitiativeSessionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(3)->setTime(9, 0);

        return [
            'title' => fake()->randomElement(['الحصة الصباحية', 'حصة نهاية الأسبوع', 'الحصة المسائية']),
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(3),
            'location' => 'دار الشباب، غرداية',
        ];
    }
}

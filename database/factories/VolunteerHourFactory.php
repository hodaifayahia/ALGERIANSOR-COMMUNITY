<?php

namespace Database\Factories;

use App\Enums\HoursStatus;
use App\Models\VolunteerHour;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass `initiative_id` and `user_id` (the institution is copied from the initiative).
 *
 * @extends Factory<VolunteerHour>
 */
class VolunteerHourFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'initiative_session_id' => null,
            'worked_on' => now()->toDateString(),
            'hours' => fake()->randomElement(['2.00', '3.00', '4.50']),
            'description' => fake()->randomElement([
                'المشاركة في تنظيف الواحة وجمع النفايات.',
                'تقديم درس في القراءة لمجموعة من المتعلمين.',
                'غرس الأشجار وسقيها في الحرم الجامعي.',
            ]),
            'status' => HoursStatus::Pending,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => HoursStatus::Approved, 'reviewed_at' => now()]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => HoursStatus::Rejected,
            'reviewed_at' => now(),
            'review_note' => 'التاريخ لا يوافق أيّ حصة من حصص المبادرة.',
        ]);
    }
}

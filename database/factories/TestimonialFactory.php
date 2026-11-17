<?php

namespace Database\Factories;

use App\Enums\TestimonialAudience;
use App\Enums\TestimonialStatus;
use App\Models\Testimonial;
use Database\Factories\Support\DemoData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a pending student testimonial without recorded consent (fictional author).
 *
 * @extends Factory<Testimonial>
 */
class TestimonialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $person = DemoData::person(fake());

        return [
            'audience' => TestimonialAudience::Student,
            'author_name' => ['ar' => $person['name_ar'], 'fr' => $person['name'], 'en' => $person['name']],
            'author_role' => null,
            'context' => null,
            'quote' => [
                'ar' => 'تجربة تطوعية مفيدة ومنظَّمة.',
                'fr' => 'Une expérience bénévole utile et bien organisée.',
                'en' => 'A useful, well-organised volunteering experience.',
            ],
            'user_id' => null,
            'organization_id' => null,
            'video_url' => null,
            'status' => TestimonialStatus::Pending,
            'consent_given_at' => null,
            'consent_photo' => false,
            'consent_video' => false,
            'consent_note' => null,
            'consent_recorded_by' => null,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => null,
            'is_featured' => false,
            'sort_order' => fake()->numberBetween(0, 50),
        ];
    }

    /**
     * Consent recorded (photo allowed, video not).
     */
    public function withConsent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'consent_given_at' => now()->subDays(3),
            'consent_photo' => true,
            'consent_video' => false,
        ]);
    }

    /**
     * Approved, with recorded consent (public).
     */
    public function approved(): static
    {
        return $this->withConsent()->state(fn (array $attributes): array => [
            'status' => TestimonialStatus::Approved,
            'approved_at' => now()->subDay(),
            'rejection_reason' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TestimonialStatus::Pending,
            'approved_at' => null,
            'approved_by' => null,
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TestimonialStatus::Rejected,
            'rejection_reason' => 'Consent form missing.',
            'approved_at' => null,
            'approved_by' => null,
        ]);
    }

    public function audience(TestimonialAudience $audience): static
    {
        return $this->state(fn (array $attributes): array => [
            'audience' => $audience,
        ]);
    }
}

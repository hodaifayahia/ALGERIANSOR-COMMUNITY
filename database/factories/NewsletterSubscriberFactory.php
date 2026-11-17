<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Enums\NewsletterSubscriptionStatus;
use App\Models\NewsletterSubscriber;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a pending (unconfirmed) address with the current newsletter consent version.
 *
 * @extends Factory<NewsletterSubscriber>
 */
class NewsletterSubscriberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'locale' => Locale::Ar,
            'status' => NewsletterSubscriptionStatus::Pending,
            'source' => 'footer',
            'consent_version' => (string) config('asr.privacy.newsletter_consent_version'),
            'consented_at' => now(),
            'confirmation_sent_at' => now(),
            'confirmed_at' => null,
            'user_id' => null,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => NewsletterSubscriptionStatus::Confirmed,
            'confirmed_at' => now(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Enums\MediaMentionKind;
use App\Models\MediaMention;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a published online mention in French with a URL and a date.
 *
 * @extends Factory<MediaMention>
 */
class MediaMentionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999_999);

        return [
            'kind' => MediaMentionKind::Online,
            'outlet' => ['ar' => 'موقع تجريبي', 'fr' => 'Site de test', 'en' => 'Test outlet'],
            'title' => [
                'ar' => 'مقال تجريبي رقم '.$number,
                'fr' => 'Article de test n° '.$number,
                'en' => 'Test article #'.$number,
            ],
            'language' => Locale::Fr,
            'url' => 'https://news.example.test/articles/'.$number,
            'published_on' => now()->subDays(fake()->numberBetween(1, 300))->toDateString(),
            'is_published' => true,
            'sort_order' => 0,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }

    public function kind(MediaMentionKind $kind): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => $kind,
        ]);
    }
}

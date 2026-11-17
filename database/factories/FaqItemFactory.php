<?php

namespace Database\Factories;

use App\Enums\FaqCategory;
use App\Models\FaqItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a published question of a random category.
 *
 * @extends Factory<FaqItem>
 */
class FaqItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999_999);

        return [
            'category' => fake()->randomElement(FaqCategory::cases()),
            'question' => [
                'ar' => 'سؤال تجريبي رقم '.$number.'؟',
                'fr' => 'Question de test n° '.$number.' ?',
                'en' => 'Test question #'.$number.'?',
            ],
            'answer' => [
                'ar' => 'إجابة تجريبية.',
                'fr' => 'Réponse de test.',
                'en' => 'Test answer.',
            ],
            'sort_order' => fake()->numberBetween(0, 50),
            'is_published' => true,
        ];
    }

    public function unpublished(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }

    public function category(FaqCategory $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => $category,
        ]);
    }
}

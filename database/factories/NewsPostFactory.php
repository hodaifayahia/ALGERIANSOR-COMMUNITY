<?php

namespace Database\Factories;

use App\Enums\NewsCategory;
use App\Models\NewsPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A published Arabic article (yesterday); states draft(), scheduled(), featured().
 *
 * @extends Factory<NewsPost>
 */
class NewsPostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement([
            'إطلاق منصة المسؤولية الاجتماعية الجزائرية بجامعة غرداية',
            'حملة تشجير في الحي الجامعي',
            'تكريم الطلبة المتطوعين في نهاية الموسم',
        ]);

        return [
            'slug' => 'news-'.Str::lower(Str::random(10)),
            'title' => ['ar' => $title],
            'excerpt' => ['ar' => 'نشاط جديد ضمن برنامج المسؤولية الاجتماعية بالجامعة.'],
            'body' => ['ar' => '<p>شارك الطلبة والأساتذة في هذا النشاط الذي يندرج ضمن برنامج المسؤولية الاجتماعية الجزائرية.</p>'],
            'category' => NewsCategory::Announcement,
            'published_at' => now()->subDay(),
            'is_featured' => false,
            'author_id' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => ['published_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => ['published_at' => now()->addWeek()]);
    }

    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => ['is_featured' => true]);
    }
}

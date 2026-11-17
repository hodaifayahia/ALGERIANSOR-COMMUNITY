<?php

namespace Database\Factories;

use App\Enums\PostType;
use App\Models\PollOption;
use App\Models\Post;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PollOption>
 */
class PollOptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_id' => Post::factory()->state(['type' => PostType::Poll, 'title' => 'استطلاع رأي', 'body' => null]),
            'label' => fake()->randomElement(['صباحًا', 'مساءً', 'نهاية الأسبوع', 'لا يهمّ']),
            'position' => fake()->numberBetween(1, 10),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A top-level comment by default. The institution is copied from the post (Comment::booted()).
 *
 * @extends Factory<Comment>
 */
class CommentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'post_id' => Post::factory(),
            'user_id' => User::factory()->student(),
            'parent_id' => null,
            'body' => '<p>'.e(fake()->randomElement([
                'فكرة رائعة، أنا مستعد للمشاركة.',
                'شكرًا على المشاركة، تجربة ملهمة.',
                'أقترح أن نتواصل مع جمعية الحي أيضًا.',
                'هل يمكن تأجيل الموعد إلى الأسبوع القادم؟',
            ])).'</p>',
        ];
    }

    /**
     * A reply to the comment (same post).
     */
    public function replyTo(Comment $parent): static
    {
        return $this->state(fn (array $attributes): array => [
            'post_id' => $parent->post_id,
            'parent_id' => $parent->getKey(),
        ]);
    }

    public function hidden(?User $by = null): static
    {
        return $this->state(fn (array $attributes): array => ['hidden_at' => now(), 'hidden_by' => $by?->getKey()]);
    }

    public function bestAnswer(): static
    {
        return $this->state(fn (array $attributes): array => ['best_answer_at' => now()]);
    }
}

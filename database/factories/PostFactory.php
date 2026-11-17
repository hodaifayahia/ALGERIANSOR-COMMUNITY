<?php

namespace Database\Factories;

use App\Enums\PostType;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A discussion by default. The institution is copied from the space (Post::booted()).
 *
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'space_id' => Space::factory(),
            'user_id' => User::factory()->student(),
            'type' => PostType::Discussion,
            'title' => null,
            'body' => '<p>'.e(fake()->randomElement([
                'ما رأيكم في تنظيم حملة تنظيف لمحيط الكلية نهاية الأسبوع؟',
                'شاركت اليوم في زيارة لدار المسنين، وكانت تجربة مؤثرة جدًا.',
                'أبحث عن زملاء مهتمين بمشروع لترشيد استهلاك الماء في الإقامة الجامعية.',
                'هل من اقتراحات لأنشطة تطوعية تناسب فترة الامتحانات؟',
            ])).'</p>',
            'link_url' => null,
            'poll_allows_multiple' => false,
        ];
    }

    public function question(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => PostType::Question,
            'title' => 'كيف أوثّق ساعات التطوع؟',
            'body' => '<p>شاركت في نشاط خيري الأسبوع الماضي، فما الطريقة الصحيحة لتوثيق الساعات؟</p>',
        ]);
    }

    public function reflection(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => PostType::Reflection,
            'title' => 'ما تعلّمته من العمل الميداني',
            'body' => '<p>العمل التطوعي يعلّمنا الإصغاء قبل الكلام، ويذكّرنا بأن الأثر الحقيقي يُبنى بالصبر.</p>',
        ]);
    }

    public function resource(): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => PostType::Resource,
            'title' => 'دليل أهداف التنمية المستدامة',
            'body' => null,
            'link_url' => 'https://www.un.org/sustainabledevelopment/ar/',
        ]);
    }

    /**
     * A poll with the given option labels (two default options).
     *
     * @param  list<string>  $options
     */
    public function poll(array $options = ['نعم', 'لا'], bool $multiple = false): static
    {
        return $this->state(fn (array $attributes): array => [
            'type' => PostType::Poll,
            'title' => 'هل تشارك في حملة التشجير القادمة؟',
            'body' => null,
            'poll_allows_multiple' => $multiple,
        ])->afterCreating(function (Post $post) use ($options): void {
            foreach (array_values($options) as $position => $label) {
                PollOption::query()->create(['post_id' => $post->getKey(), 'label' => $label, 'position' => $position + 1]);
            }
        });
    }

    public function hidden(?User $by = null): static
    {
        return $this->state(fn (array $attributes): array => ['hidden_at' => now(), 'hidden_by' => $by?->getKey()]);
    }

    public function pinned(): static
    {
        return $this->state(fn (array $attributes): array => ['pinned_at' => now()]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pass `conversation_id` and `user_id` (the institution is copied from the conversation).
 *
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'body' => fake()->randomElement([
                'السلام عليكم، هل موعد الاجتماع ما زال يوم الخميس؟',
                'شكرًا على المشاركة، سأرسل لكم الملف قبل نهاية الأسبوع.',
                'هل يمكنني الانضمام إلى فريق التنظيم؟',
                'تمّ تأكيد القاعة، نلتقي على الساعة العاشرة صباحًا.',
                'أحتاج إلى بعض التوضيحات بخصوص المشروع.',
            ]),
            'edited_at' => null,
        ];
    }

    public function edited(): static
    {
        return $this->state(fn (array $attributes): array => ['edited_at' => now()]);
    }
}

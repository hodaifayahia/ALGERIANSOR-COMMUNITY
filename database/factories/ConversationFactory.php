<?php

namespace Database\Factories;

use App\Enums\ConversationType;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Conversation>
 */
class ConversationFactory extends Factory
{
    /**
     * A group without participants; use direct() or group() to add them.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'institution_id' => null,
            'type' => ConversationType::Group,
            'title' => fake()->randomElement(['فريق حملة التشجير', 'لجنة تنظيم الندوة', 'متطوعو محو الأمية', 'نادي القراءة']),
            'created_by' => null,
            'direct_key' => null,
            'last_message_at' => null,
        ];
    }

    /**
     * The 1:1 conversation of two members (institution of the first one), both active participants.
     */
    public function direct(User $first, User $second): static
    {
        return $this->state(fn (array $attributes): array => [
            'institution_id' => $first->institution_id ?? $second->institution_id,
            'type' => ConversationType::Direct,
            'title' => null,
            'created_by' => $first->getKey(),
            'direct_key' => Conversation::directKey($first, $second),
        ])->afterCreating(function (Conversation $conversation) use ($first, $second): void {
            foreach ([$first, $second] as $user) {
                ConversationParticipant::query()->create([
                    'conversation_id' => $conversation->getKey(),
                    'user_id' => $user->getKey(),
                    'joined_at' => now(),
                ]);
            }
        });
    }

    /**
     * A group owned (and administered) by the owner, with the members as active participants.
     *
     * @param  iterable<User>  $members
     */
    public function group(User $owner, iterable $members = []): static
    {
        return $this->state(fn (array $attributes): array => [
            'institution_id' => $owner->institution_id,
            'type' => ConversationType::Group,
            'created_by' => $owner->getKey(),
            'direct_key' => null,
        ])->afterCreating(function (Conversation $conversation) use ($owner, $members): void {
            ConversationParticipant::query()->create([
                'conversation_id' => $conversation->getKey(),
                'user_id' => $owner->getKey(),
                'is_admin' => true,
                'joined_at' => now(),
            ]);

            foreach ($members as $member) {
                if ((int) $member->getKey() === (int) $owner->getKey()) {
                    continue;
                }

                ConversationParticipant::query()->create([
                    'conversation_id' => $conversation->getKey(),
                    'user_id' => $member->getKey(),
                    'joined_at' => now(),
                ]);
            }
        });
    }
}

<?php

namespace Database\Factories;

use App\Enums\ReactionType;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * A like on a new post by default.
 *
 * @extends Factory<Reaction>
 */
class ReactionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'reactable_type' => (new Post)->getMorphClass(),
            'reactable_id' => Post::factory(),
            'type' => ReactionType::Like,
        ];
    }

    public function on(Model $reactable): static
    {
        return $this->state(fn (array $attributes): array => [
            'reactable_type' => $reactable->getMorphClass(),
            'reactable_id' => $reactable->getKey(),
        ]);
    }

    public function ofType(ReactionType $type): static
    {
        return $this->state(fn (array $attributes): array => ['type' => $type]);
    }
}

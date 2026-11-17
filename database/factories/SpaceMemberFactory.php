<?php

namespace Database\Factories;

use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An active member of a space by default.
 *
 * @extends Factory<SpaceMember>
 */
class SpaceMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'space_id' => Space::factory(),
            'user_id' => User::factory()->student(),
            'role' => SpaceRole::Member,
            'status' => SpaceMemberStatus::Active,
            'club_office' => null,
            'invited_by' => null,
            'muted_until' => null,
            'joined_at' => now(),
        ];
    }

    public function owner(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => SpaceRole::Owner]);
    }

    public function moderator(): static
    {
        return $this->state(fn (array $attributes): array => ['role' => SpaceRole::Moderator]);
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SpaceMemberStatus::Pending, 'joined_at' => null]);
    }

    public function invited(?User $inviter = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SpaceMemberStatus::Invited,
            'invited_by' => $inviter?->getKey(),
            'joined_at' => null,
        ]);
    }

    public function banned(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => SpaceMemberStatus::Banned]);
    }

    public function muted(): static
    {
        return $this->state(fn (array $attributes): array => ['muted_until' => now()->addWeek()]);
    }
}

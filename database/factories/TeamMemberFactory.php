<?php

namespace Database\Factories;

use App\Enums\TeamGroup;
use App\Models\TeamMember;
use Database\Factories\Support\DemoData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: an unpublished community team member without photo consent (fictional name).
 *
 * @extends Factory<TeamMember>
 */
class TeamMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $person = DemoData::person(fake());

        return [
            'group' => TeamGroup::Community,
            'name_ar' => $person['name_ar'],
            'name_latin' => $person['name'],
            'role' => ['ar' => 'منسّق', 'fr' => 'Coordinateur', 'en' => 'Coordinator'],
            'bio' => null,
            'linkedin_url' => null,
            'photo_consent_at' => null,
            'sort_order' => fake()->numberBetween(0, 50),
            'is_published' => false,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => true,
        ]);
    }

    public function group(TeamGroup $group): static
    {
        return $this->state(fn (array $attributes): array => [
            'group' => $group,
        ]);
    }

    public function withPhotoConsent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'photo_consent_at' => now()->subDays(2),
        ]);
    }
}

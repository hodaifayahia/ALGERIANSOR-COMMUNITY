<?php

namespace Database\Factories;

use App\Enums\OrganizationMemberRole;
use App\Enums\OrganizationType;
use App\Enums\PartnerTier;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: an active partner organisation without display tier, not shown on the public site.
 *
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{ar: string, fr: string, en: string, type: OrganizationType} $kind */
        $kind = fake()->randomElement([
            ['ar' => 'شركة تجريبية', 'fr' => 'Entreprise de test', 'en' => 'Test Company', 'type' => OrganizationType::Company],
            ['ar' => 'جمعية تجريبية', 'fr' => 'Association de test', 'en' => 'Test Association', 'type' => OrganizationType::Association],
            ['ar' => 'تعاونية تجريبية', 'fr' => 'Coopérative de test', 'en' => 'Test Cooperative', 'type' => OrganizationType::Cooperative],
            ['ar' => 'مؤسسة ناشئة تجريبية', 'fr' => 'Start-up de test', 'en' => 'Test Startup', 'type' => OrganizationType::Startup],
        ]);

        $number = fake()->unique()->numberBetween(1, 999_999);

        return [
            'name' => [
                'ar' => $kind['ar'].' '.$number,
                'fr' => $kind['fr'].' '.$number,
                'en' => $kind['en'].' '.$number,
            ],
            'short_name' => null,
            'description' => null,
            'type' => $kind['type'],
            'tier' => null,
            'website' => null,
            'email' => null,
            'phone' => null,
            'city' => null,
            'social_links' => null,
            'is_active' => true,
            'is_public' => false,
            'sort_order' => fake()->numberBetween(0, 50),
            'partnership_started_at' => now()->subDays(fake()->numberBetween(1, 700))->toDateString(),
        ];
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => true,
            'is_public' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function tier(PartnerTier $tier): static
    {
        return $this->state(fn (array $attributes): array => [
            'tier' => $tier,
        ]);
    }

    /**
     * Attaches an owner after creating: the given user, else a new partner user.
     */
    public function withOwner(?User $user = null): static
    {
        return $this->afterCreating(function (Organization $organization) use ($user): void {
            if ($user === null) {
                User::factory()->partner($organization)->create();

                return;
            }

            $organization->members()->syncWithoutDetaching([
                $user->getKey() => ['role' => OrganizationMemberRole::Owner->value],
            ]);
            $user->unsetRelation('organizations');
        });
    }
}

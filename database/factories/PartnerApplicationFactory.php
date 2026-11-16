<?php

namespace Database\Factories;

use App\Enums\OrganizationType;
use App\Enums\PartnerApplicationStatus;
use App\Enums\PartnershipInterest;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a pending application with explicit consent and a clearly fictional contact (`example.com`).
 *
 * @extends Factory<PartnerApplication>
 */
class PartnerApplicationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999_999);

        /** @var list<PartnershipInterest> $interests */
        $interests = fake()->randomElements(PartnershipInterest::cases(), fake()->numberBetween(1, 3));

        return [
            'status' => PartnerApplicationStatus::Pending,
            'organization_name' => 'Organisation de test '.$number,
            'organization_type' => fake()->randomElement(OrganizationType::cases()),
            'website' => null,
            'city' => null,
            'contact_name' => 'Contact Test '.$number,
            'contact_name_ar' => null,
            'contact_role' => null,
            'contact_email' => 'partner.applicant.'.$number.'@example.com',
            'contact_phone' => null,
            'interests' => $interests,
            'message' => null,
            'locale' => 'ar',
            'privacy_consent_at' => now(),
            'terms_accepted_at' => now(),
            'consent_version' => config('asr.privacy.consent_version'),
        ];
    }

    /**
     * Approved: linked to the organisation and partner account (created when not given).
     */
    public function approved(?Organization $organization = null, ?User $user = null): static
    {
        return $this->state(function (array $attributes) use ($organization, $user): array {
            $organization ??= Organization::factory()->create();
            $user ??= User::factory()->partner($organization)->create();

            return [
                'status' => PartnerApplicationStatus::Approved,
                'reviewed_at' => now(),
                'organization_id' => $organization->getKey(),
                'user_id' => $user->getKey(),
            ];
        });
    }

    public function rejected(string $reason = 'Le projet ne correspond pas aux activités actuelles du programme.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PartnerApplicationStatus::Rejected,
            'reviewed_at' => now(),
            'decision_note' => $reason,
        ]);
    }
}

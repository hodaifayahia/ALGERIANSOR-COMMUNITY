<?php

namespace Database\Factories;

use App\Enums\AgreementStatus;
use App\Enums\AgreementType;
use App\Models\Agreement;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A proposed partnership agreement without organisation (see forOrganization()); `primary()` = the ASR agreement.
 *
 * @extends Factory<Agreement>
 */
class AgreementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->randomElement([
            'اتفاقية شراكة مع جمعية واحة الخير',
            'مذكرة تفاهم مع حاضنة غرداية للمؤسسات الناشئة',
            'اتفاقية تعاون في مجال التكوين والتطوع',
        ]);

        return [
            'organization_id' => null,
            'institution_id' => null,
            'title' => ['ar' => $title, 'fr' => 'Convention de partenariat', 'en' => 'Partnership agreement'],
            'type' => AgreementType::Partnership,
            'status' => AgreementStatus::Proposed,
            'reference' => null,
            'signed_at' => null,
            'start_date' => null,
            'end_date' => null,
            'objectives' => ['ar' => 'تنظيم أنشطة تطوعية مشتركة وتأطير الطلبة في المشاريع المجتمعية.'],
            'parties' => [],
            'commitments' => [],
            'signatories' => [],
            'responsible_persons' => null,
            'is_primary' => false,
            'created_by' => null,
        ];
    }

    public function forOrganization(Organization $organization): static
    {
        return $this->state(fn (array $attributes): array => ['organization_id' => $organization->getKey()]);
    }

    public function signed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AgreementStatus::Signed,
            'reference' => 'ASR/'.now()->year.'/'.fake()->numberBetween(10, 99),
            'signed_at' => now()->subMonth()->toDateString(),
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addYears(2)->toDateString(),
        ]);
    }

    public function primary(): static
    {
        return $this->signed()->state(fn (array $attributes): array => [
            'title' => [
                'ar' => 'اتفاقية المسؤولية الاجتماعية الجزائرية',
                'fr' => 'Convention de la responsabilité sociale algérienne',
                'en' => 'Algerian Social Responsibility agreement',
            ],
            'type' => AgreementType::Framework,
            'is_primary' => true,
        ]);
    }
}

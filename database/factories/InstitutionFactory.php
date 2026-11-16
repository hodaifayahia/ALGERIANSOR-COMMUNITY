<?php

namespace Database\Factories;

use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * A demo university with a unique code, slug and e-mail domain, open to registrations.
 *
 * @extends Factory<Institution>
 */
class InstitutionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $number = fake()->unique()->numberBetween(1, 999_999);
        $code = 'U'.Str::upper(Str::padLeft(base_convert((string) $number, 10, 36), 4, '0'));

        return [
            'code' => $code,
            'slug' => 'universite-test-'.$number,
            'name' => [
                'ar' => 'جامعة تجريبية '.$number,
                'fr' => 'Université de test '.$number,
                'en' => 'Test University '.$number,
            ],
            'short_name' => [
                'ar' => 'جامعة تجريبية',
                'fr' => 'Univ. de test',
                'en' => 'Test Univ.',
            ],
            'city' => [
                'ar' => 'مدينة تجريبية',
                'fr' => 'Ville de test',
                'en' => 'Test City',
            ],
            'website' => null,
            'email_domains' => ['univ-test-'.$number.'.example'],
            'restrict_email_domains' => false,
            'registration_open' => true,
            'teachers_require_approval' => true,
            'staff_require_approval' => false,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(2, 50),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function closedToRegistrations(): static
    {
        return $this->state(fn (array $attributes): array => [
            'registration_open' => false,
        ]);
    }

    /**
     * Registration limited to the given e-mail domains.
     *
     * @param  list<string>  $domains
     */
    public function restrictedTo(array $domains): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_domains' => array_values(array_map(fn (string $domain): string => Str::lower(ltrim(trim($domain), '@')), $domains)),
            'restrict_email_domains' => true,
        ]);
    }

    public function withApproval(bool $teachers = true, bool $staff = true): static
    {
        return $this->state(fn (array $attributes): array => [
            'teachers_require_approval' => $teachers,
            'staff_require_approval' => $staff,
        ]);
    }
}

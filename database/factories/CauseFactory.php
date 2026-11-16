<?php

namespace Database\Factories;

use App\Models\Cause;
use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a non-SDG cause shared by every institution (no institution).
 *
 * @extends Factory<Cause>
 */
class CauseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{ar: string, fr: string, en: string, icon: string} $theme */
        $theme = fake()->randomElement([
            ['ar' => 'محو الأمية', 'fr' => 'Alphabétisation', 'en' => 'Literacy', 'icon' => 'OutlinedBookOpen'],
            ['ar' => 'نظافة الأحياء', 'fr' => 'Propreté des quartiers', 'en' => 'Clean neighbourhoods', 'icon' => 'OutlinedSparkles'],
            ['ar' => 'التبرع بالدم', 'fr' => 'Don de sang', 'en' => 'Blood donation', 'icon' => 'OutlinedHeart'],
            ['ar' => 'الدعم المدرسي', 'fr' => 'Soutien scolaire', 'en' => 'School support', 'icon' => 'OutlinedAcademicCap'],
        ]);
        $suffix = fake()->unique()->numberBetween(1, 99_999);

        return [
            'institution_id' => null,
            'slug' => null,
            'sdg_number' => null,
            'name' => [
                'ar' => $theme['ar'].' '.$suffix,
                'fr' => $theme['fr'].' '.$suffix,
                'en' => $theme['en'].' '.$suffix,
            ],
            'description' => [
                'ar' => 'مبادرات تطوعية يقودها الطلبة في '.$theme['ar'].'.',
                'fr' => 'Initiatives bénévoles menées par les étudiants : '.mb_strtolower($theme['fr']).'.',
                'en' => 'Student-led volunteering for '.mb_strtolower($theme['en']).'.',
            ],
            'color' => fake()->randomElement(['#0E7C86', '#1F6F4A', '#C8892B', '#03666F']),
            'icon' => $theme['icon'],
            'sort_order' => fake()->numberBetween(20, 99),
            'is_active' => true,
        ];
    }

    /**
     * A UN Sustainable Development Goal.
     */
    public function sdg(int $number): static
    {
        return $this->state(fn (array $attributes): array => [
            'sdg_number' => $number,
            'slug' => 'sdg-'.$number,
            'sort_order' => $number,
        ]);
    }

    /**
     * A local cause of the institution (the default is shared by every institution).
     */
    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => [
            'institution_id' => $institution->getKey(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Models\Faculty;
use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Faculty>
 */
class FacultyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{name: array{ar: string, fr: string, en: string}, short_name: array{ar: string, fr: string, en: string}} $faculty */
        $faculty = fake()->randomElement([
            [
                'name' => ['ar' => 'كلية العلوم الاقتصادية', 'fr' => 'Faculté des sciences économiques', 'en' => 'Faculty of Economic Sciences'],
                'short_name' => ['ar' => 'العلوم الاقتصادية', 'fr' => 'Sciences économiques', 'en' => 'Economics'],
            ],
            [
                'name' => ['ar' => 'كلية العلوم والتكنولوجيا', 'fr' => 'Faculté des sciences et de la technologie', 'en' => 'Faculty of Science and Technology'],
                'short_name' => ['ar' => 'العلوم والتكنولوجيا', 'fr' => 'Sciences et technologie', 'en' => 'Science & Technology'],
            ],
            [
                'name' => ['ar' => 'كلية الآداب واللغات', 'fr' => 'Faculté des lettres et des langues', 'en' => 'Faculty of Literature and Languages'],
                'short_name' => ['ar' => 'الآداب واللغات', 'fr' => 'Lettres et langues', 'en' => 'Literature & Languages'],
            ],
            [
                'name' => ['ar' => 'كلية الحقوق والعلوم السياسية', 'fr' => 'Faculté de droit et des sciences politiques', 'en' => 'Faculty of Law and Political Science'],
                'short_name' => ['ar' => 'الحقوق والعلوم السياسية', 'fr' => 'Droit et sciences politiques', 'en' => 'Law & Political Science'],
            ],
        ]);

        return [
            'institution_id' => fn (): int => Institution::primaryId(),
            'code' => 'F'.Str::upper(fake()->unique()->bothify('??##')),
            'name' => $faculty['name'],
            'short_name' => $faculty['short_name'],
            'sort_order' => fake()->numberBetween(0, 20),
            'is_active' => true,
        ];
    }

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

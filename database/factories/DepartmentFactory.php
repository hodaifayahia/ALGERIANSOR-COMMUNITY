<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * The department's institution is copied from its faculty on save (Department::booted()).
 *
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{ar: string, fr: string, en: string} $name */
        $name = fake()->randomElement([
            ['ar' => 'قسم العلوم الاقتصادية', 'fr' => 'Département des sciences économiques', 'en' => 'Department of Economic Sciences'],
            ['ar' => 'قسم علوم التسيير', 'fr' => 'Département des sciences de gestion', 'en' => 'Department of Management Sciences'],
            ['ar' => 'قسم الرياضيات والإعلام الآلي', 'fr' => 'Département de mathématiques et informatique', 'en' => 'Department of Mathematics and Computer Science'],
            ['ar' => 'قسم اللغة والأدب العربي', 'fr' => 'Département de langue et littérature arabes', 'en' => 'Department of Arabic Language and Literature'],
            ['ar' => 'قسم التاريخ', 'fr' => 'Département d’histoire', 'en' => 'Department of History'],
            ['ar' => 'قسم البيولوجيا', 'fr' => 'Département de biologie', 'en' => 'Department of Biology'],
        ]);

        return [
            'faculty_id' => Faculty::factory(),
            'code' => 'D'.Str::upper(fake()->unique()->bothify('??###')),
            'name' => $name,
            'sort_order' => fake()->numberBetween(0, 20),
            'is_active' => true,
        ];
    }

    /**
     * A department of a new faculty of the institution (the department copies its faculty's institution).
     */
    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => [
            'faculty_id' => Faculty::factory()->forInstitution($institution),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}

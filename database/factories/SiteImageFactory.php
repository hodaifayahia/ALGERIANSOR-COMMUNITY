<?php

namespace Database\Factories;

use App\Models\SiteImage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Default state: a site image row with a test key (catalogue keys are seeded by PublicSiteSeeder) and no upload.
 *
 * @extends Factory<SiteImage>
 */
class SiteImageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'key' => 'test.image-'.Str::lower(Str::random(10)),
            'alt' => ['ar' => 'صورة تجريبية', 'fr' => 'Image de test', 'en' => 'Test image'],
            'updated_by' => null,
        ];
    }

    public function forKey(string $key): static
    {
        return $this->state(fn (array $attributes): array => [
            'key' => $key,
        ]);
    }
}

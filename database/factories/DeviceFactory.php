<?php

namespace Database\Factories;

use App\Enums\DevicePlatform;
use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * An Android phone of a student, registered without an access token; pass the member with `user_id`.
 *
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'personal_access_token_id' => null,
            'platform' => DevicePlatform::Android,
            'token' => Str::random(152),
            'name' => 'هاتف '.fake()->randomElement(['سامسونغ', 'شاومي', 'أوبو']),
            'last_seen_at' => now(),
        ];
    }

    public function android(): static
    {
        return $this->state(fn (array $attributes): array => ['platform' => DevicePlatform::Android]);
    }

    public function ios(): static
    {
        return $this->state(fn (array $attributes): array => ['platform' => DevicePlatform::Ios, 'name' => 'iPhone']);
    }

    public function web(): static
    {
        return $this->state(fn (array $attributes): array => ['platform' => DevicePlatform::Web, 'name' => 'Firefox']);
    }
}

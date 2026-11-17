<?php

namespace Database\Factories;

use App\Enums\ContactCategory;
use App\Enums\ContactMessageStatus;
use App\Enums\Locale;
use App\Models\ContactMessage;
use Database\Factories\Support\DemoData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a new message from a guest (fictional sender) with the current contact consent version.
 *
 * @extends Factory<ContactMessage>
 */
class ContactMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $person = DemoData::person(fake());

        return [
            'category' => fake()->randomElement(ContactCategory::cases()),
            'name' => $person['name'],
            'email' => fake()->unique()->safeEmail(),
            'phone' => null,
            'organization' => null,
            'subject' => 'Question about the platform',
            'message' => 'Hello, I would like to know more about the programme.',
            'locale' => Locale::Fr,
            'status' => ContactMessageStatus::New,
            'user_id' => null,
            'assigned_to' => null,
            'handled_at' => null,
            'admin_note' => null,
            'consent_version' => (string) config('asr.privacy.contact_consent_version'),
            'consented_at' => now(),
        ];
    }

    public function status(ContactMessageStatus $status): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'handled_at' => $status->isOpen() ? null : now(),
        ]);
    }
}

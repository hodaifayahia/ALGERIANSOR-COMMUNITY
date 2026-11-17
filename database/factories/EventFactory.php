<?php

namespace Database\Factories;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * A draft on-site workshop of the primary institution, in a week, without capacity.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{0: string, 1: string} $event */
        $event = fake()->randomElement([
            ['ورشة كتابة المشاريع التطوعية', '<p>ورشة تطبيقية لتعلّم صياغة مشروع تطوعي من الفكرة إلى الميزانية.</p>'],
            ['ندوة حول التنمية المستدامة في الواحات', '<p>لقاء مع باحثين حول حماية واحات غرداية وترشيد المياه.</p>'],
            ['حملة تنظيف الحي الجامعي', '<p>نلتقي أمام المكتبة المركزية ومعنا القفازات والأكياس.</p>'],
        ]);

        $startsAt = now()->addWeek()->setTime(10, 0);

        return [
            'institution_id' => fn (): int => Institution::primaryId(),
            'organizer_id' => null,
            'space_id' => null,
            'title' => $event[0],
            'description' => $event[1],
            'type' => EventType::Workshop,
            'format' => EventFormat::OnSite,
            'location' => 'قاعة المحاضرات الكبرى، جامعة غرداية',
            'online_url' => null,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addHours(2),
            'registration_deadline' => null,
            'capacity' => null,
            'waitlist_enabled' => true,
            'is_public' => false,
            'status' => EventStatus::Draft,
        ];
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => ['institution_id' => $institution->getKey()]);
    }

    /**
     * Organised by the user (in their institution).
     */
    public function organisedBy(User $organiser): static
    {
        return $this->state(fn (array $attributes): array => [
            'organizer_id' => $organiser->getKey(),
            'institution_id' => $organiser->institution_id ?? Institution::primaryId(),
        ]);
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EventStatus::Published]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => EventStatus::Cancelled]);
    }

    public function online(): static
    {
        return $this->state(fn (array $attributes): array => [
            'format' => EventFormat::Online,
            'location' => null,
            'online_url' => 'https://meet.example.org/asr-'.fake()->lexify('????'),
            'type' => EventType::Conference,
        ]);
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes): array => ['is_public' => true]);
    }

    public function withCapacity(int $capacity): static
    {
        return $this->state(fn (array $attributes): array => ['capacity' => $capacity]);
    }

    /**
     * Capacity 1, taken by a new student of the event's institution.
     */
    public function full(): static
    {
        return $this->withCapacity(1)->afterCreating(function (Event $event): void {
            $student = User::factory()->student()->create(['institution_id' => $event->institution_id]);

            EventRegistration::query()->create([
                'event_id' => $event->getKey(),
                'user_id' => $student->getKey(),
                'status' => RegistrationStatus::Registered,
            ]);
        });
    }

    /**
     * Took place last week.
     */
    public function past(): static
    {
        return $this->state(function (array $attributes): array {
            $startsAt = now()->subWeek()->setTime(10, 0);

            return ['starts_at' => $startsAt, 'ends_at' => $startsAt->copy()->addHours(2)];
        });
    }
}

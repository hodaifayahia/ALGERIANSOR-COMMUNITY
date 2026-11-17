<?php

namespace Database\Factories;

use App\Enums\InitiativeStatus;
use App\Models\Initiative;
use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Initiative>
 */
class InitiativeFactory extends Factory
{
    /**
     * A draft initiative of the primary institution that started yesterday and lasts a month, without slot limit.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{0: string, 1: string} $initiative */
        $initiative = fake()->randomElement([
            ['تنظيف واحة غرداية', '<p>حملة تطوعية لتنظيف الواحة وغرس النخيل بالتعاون مع جمعيات الحي.</p>'],
            ['دعم محو الأمية', '<p>دروس مسائية في القراءة والكتابة لفائدة الكبار في دار الشباب.</p>'],
            ['حملة تشجير الحرم الجامعي', '<p>غرس الأشجار وسقيها داخل الحرم الجامعي طوال الموسم.</p>'],
        ]);

        return [
            'institution_id' => fn (): int => Institution::primaryId(),
            'supervisor_id' => null,
            'title' => $initiative[0],
            'description' => $initiative[1],
            'location' => 'غرداية',
            'starts_on' => now()->subDay()->toDateString(),
            'ends_on' => now()->addMonth()->toDateString(),
            'slots' => null,
            'status' => InitiativeStatus::Draft,
        ];
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => ['institution_id' => $institution->getKey()]);
    }

    public function supervisedBy(User $supervisor): static
    {
        return $this->state(fn (array $attributes): array => [
            'supervisor_id' => $supervisor->getKey(),
            'institution_id' => $supervisor->institution_id ?? Institution::primaryId(),
        ]);
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes): array => ['status' => InitiativeStatus::Open]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => InitiativeStatus::Completed,
            'starts_on' => now()->subMonths(2)->toDateString(),
            'ends_on' => now()->subMonth()->toDateString(),
        ]);
    }
}

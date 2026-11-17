<?php

namespace Database\Factories;

use App\Enums\MfiStage;
use App\Models\MfiJourney;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MfiJourney>
 */
class MfiJourneyFactory extends Factory
{
    /**
     * A journey at the idea stage of a new student (in the student's institution).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{0: string, 1: string} $venture */
        $venture = fake()->randomElement([
            ['تمور الواحة', 'تسويق تمور غرداية مباشرة من الفلاحين إلى المستهلكين.'],
            ['حِرَف ميزاب', 'منصة لبيع منتجات الحرفيين المحليين عبر الإنترنت.'],
            ['طاقة الصحراء', 'حلول شمسية صغيرة لسقي البساتين العائلية.'],
        ]);

        return [
            'user_id' => User::factory()->student(),
            'institution_id' => fn (array $attributes): int => (int) User::withoutGlobalScopes()->whereKey($attributes['user_id'])->value('institution_id'),
            'mentor_id' => null,
            'project_id' => null,
            'venture_name' => $venture[0],
            'tagline' => $venture[1],
            'stage' => MfiStage::Idea,
            'is_social_enterprise' => false,
            'is_public' => false,
            'launched_at' => null,
        ];
    }

    public function forStudent(User $student): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $student->getKey(),
            'institution_id' => $student->institution_id,
        ]);
    }

    public function atStage(MfiStage $stage): static
    {
        return $this->state(fn (array $attributes): array => [
            'stage' => $stage,
            'launched_at' => null,
        ]);
    }

    public function launched(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stage' => MfiStage::Launch,
            'launched_at' => now()->subWeek(),
        ]);
    }

    public function withMentor(User $mentor): static
    {
        return $this->state(fn (array $attributes): array => ['mentor_id' => $mentor->getKey()]);
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes): array => ['is_public' => true]);
    }
}

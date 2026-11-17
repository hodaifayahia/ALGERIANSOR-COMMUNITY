<?php

namespace Database\Factories;

use App\Enums\PointSource;
use App\Models\Institution;
use App\Models\PointEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;

/**
 * A manual entry of 10 points; pass the member with forUser() and a subject with forSubject().
 *
 * @extends Factory<PointEntry>
 */
class PointEntryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->student(),
            'institution_id' => fn (array $attributes): int => self::institutionOf($attributes['user_id']),
            'source' => PointSource::Manual,
            'points' => 10,
            'quantity' => '1.00',
            'subject_type' => null,
            'subject_id' => null,
            'reason' => 'مساهمة مميزة في تنظيم نشاط الخلية.',
            'awarded_by' => null,
        ];
    }

    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => $user->getKey(),
            'institution_id' => $user->institution_id ?? Institution::primaryId(),
        ]);
    }

    public function forSubject(PointSource $source, Model $subject, int $points = 10): static
    {
        return $this->state(fn (array $attributes): array => [
            'source' => $source,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'points' => $points,
            'reason' => null,
        ]);
    }

    private static function institutionOf(mixed $userId): int
    {
        /** The member may belong to any institution: read it unscoped. */
        $institutionId = User::withoutInstitutionScope()->whereKey($userId)->value('institution_id');

        return is_numeric($institutionId) ? (int) $institutionId : Institution::primaryId();
    }
}

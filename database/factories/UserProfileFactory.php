<?php

namespace Database\Factories;

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use Database\Factories\Support\DemoData;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Default state: a complete student profile (level, student id, faculty and one of its departments).
 * The profile's institution is copied from its user on save (UserProfile::booted()).
 *
 * @extends Factory<UserProfile>
 */
class UserProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $level = $this->randomLevel();

        return [
            'user_id' => User::factory(),
            'member_type' => MemberType::Student,
            'level' => $level,
            'student_id' => $this->uniqueStudentId($level),
            'employee_id' => null,
            'faculty_id' => fn (array $attributes): ?Factory => $this->facultyForUser($attributes['user_id'] ?? null),
            'department_id' => fn (array $attributes): ?Factory => $attributes['faculty_id'] === null
                ? null
                : Department::factory()->state(['faculty_id' => $attributes['faculty_id']]),
            'phone' => fake()->boolean(70) ? DemoData::mobile(fake()) : null,
            'bio' => null,
            'skills' => DemoData::randomSkills(fake()),
            'visibility' => ProfileVisibility::Platform,
        ];
    }

    public function student(?AcademicLevel $level = null): static
    {
        return $this->state(function (array $attributes) use ($level): array {
            $level ??= $this->randomLevel();

            return [
                'member_type' => MemberType::Student,
                'level' => $level,
                'student_id' => $this->uniqueStudentId($level),
                'employee_id' => null,
            ];
        });
    }

    public function teacher(): static
    {
        return $this->state(fn (array $attributes): array => [
            'member_type' => MemberType::Teacher,
            'level' => null,
            'student_id' => null,
            'employee_id' => DemoData::employeeId(true, fake()->unique()->numberBetween(1, 99_999)),
        ]);
    }

    public function staff(): static
    {
        return $this->state(fn (array $attributes): array => [
            'member_type' => MemberType::Staff,
            'level' => null,
            'student_id' => null,
            'employee_id' => DemoData::employeeId(false, fake()->unique()->numberBetween(1, 99_999)),
        ]);
    }

    /**
     * A graduated student (ADR-045): level, student id, faculty and department kept as history.
     */
    public function alumni(?int $graduationYear = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'member_type' => MemberType::Alumni,
            'level' => AcademicLevel::M2,
            'student_id' => $this->uniqueStudentId(AcademicLevel::M2),
            'employee_id' => null,
            'graduation_year' => $graduationYear ?? (int) now()->subYear()->year,
            'graduated_at' => now(),
            'graduated_by' => null,
        ]);
    }

    public function forMemberType(MemberType $memberType): static
    {
        return match ($memberType) {
            MemberType::Student => $this->student(),
            MemberType::Teacher => $this->teacher(),
            MemberType::Staff => $this->staff(),
            MemberType::Alumni => $this->alumni(),
        };
    }

    public function visibility(ProfileVisibility $visibility): static
    {
        return $this->state(fn (array $attributes): array => [
            'visibility' => $visibility,
        ]);
    }

    /**
     * A faculty of the user's institution, or none for an institution-less user (national admins, partners).
     * The user is read without the institution scope: the factory may run while another institution is viewed.
     *
     * @return Factory<Faculty>|null
     */
    protected function facultyForUser(mixed $userId): ?Factory
    {
        if ($userId === null) {
            return Faculty::factory();
        }

        $user = User::query()->withoutGlobalScopes()->whereKey($userId)->first(['id', 'institution_id']);

        if ($user === null) {
            return Faculty::factory();
        }

        return $user->institution_id === null
            ? null
            : Faculty::factory()->state(['institution_id' => $user->institution_id]);
    }

    /**
     * Licence levels are the most common.
     */
    protected function randomLevel(): AcademicLevel
    {
        /** @var AcademicLevel $level */
        $level = fake()->randomElement([
            AcademicLevel::L1, AcademicLevel::L1, AcademicLevel::L1,
            AcademicLevel::L2, AcademicLevel::L2,
            AcademicLevel::L3, AcademicLevel::L3,
            AcademicLevel::M1,
            AcademicLevel::M2,
            AcademicLevel::Phd,
        ]);

        return $level;
    }

    protected function uniqueStudentId(AcademicLevel $level): string
    {
        return DemoData::studentId(DemoData::enrolmentYear($level), fake()->unique()->numberBetween(1, 999_999));
    }
}

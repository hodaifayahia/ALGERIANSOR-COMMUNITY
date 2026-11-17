<?php

namespace Database\Factories;

use App\Enums\ProjectCategory;
use App\Enums\ProjectMemberRole;
use App\Enums\ProjectStatus;
use App\Models\Institution;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * A draft project of the primary institution, without lead or team (see withTeam()).
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{0: string, 1: string, 2: ProjectCategory} $project */
        $project = fake()->randomElement([
            ['تدوير النفايات البلاستيكية في الحي', 'جمع النفايات البلاستيكية وفرزها وتحويلها إلى منتجات مفيدة بمشاركة سكان الحي.', ProjectCategory::Environment],
            ['دروس دعم مجانية لتلاميذ الأحياء الهشة', 'حصص دعم أسبوعية في الرياضيات واللغات يقدمها طلبة متطوعون.', ProjectCategory::Education],
            ['قافلة توعية صحية', 'حملات توعية بأمراض السكري والضغط في القرى المجاورة بالتعاون مع أطباء متطوعين.', ProjectCategory::Health],
        ]);

        return [
            'institution_id' => fn (): int => Institution::primaryId(),
            'lead_id' => null,
            'title' => $project[0],
            'summary' => $project[1],
            'problem' => 'يعاني الحي من غياب حلول مستدامة لهذه المشكلة.',
            'target_community' => 'سكان الحي والشباب',
            'solution' => 'فريق طلابي ينظم أنشطة دورية بالتعاون مع الجمعيات المحلية.',
            'category' => $project[2],
            'budget_estimate' => '150000.00',
            'duration_months' => 6,
            'required_support' => 'دعم لوجستي وتأطير من أستاذ.',
            'status' => ProjectStatus::Draft,
            'is_public' => false,
        ];
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => ['institution_id' => $institution->getKey()]);
    }

    /**
     * The lead (team row with role lead) and the members (team rows with role member), in the lead's institution.
     *
     * @param  iterable<User>  $members
     */
    public function withTeam(User $lead, iterable $members = []): static
    {
        $members = collect($members)->values();

        return $this->state(fn (array $attributes): array => [
            'lead_id' => $lead->getKey(),
            'institution_id' => $lead->institution_id ?? Institution::primaryId(),
        ])->afterCreating(function (Project $project) use ($lead, $members): void {
            ProjectMember::query()->create([
                'project_id' => $project->id,
                'user_id' => $lead->getKey(),
                'role' => ProjectMemberRole::Lead,
                'joined_at' => now(),
            ]);

            foreach ($members as $member) {
                ProjectMember::query()->create([
                    'project_id' => $project->id,
                    'user_id' => $member->getKey(),
                    'role' => ProjectMemberRole::Member,
                    'joined_at' => now(),
                ]);
            }
        });
    }

    public function submitted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Submitted,
            'submitted_at' => now()->subDays(3),
        ]);
    }

    public function underReview(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::UnderReview,
            'submitted_at' => now()->subDays(5),
        ]);
    }

    public function needsChanges(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::NeedsChanges,
            'submitted_at' => now()->subDays(10),
            'decided_at' => now()->subDay(),
            'decision_note' => 'يرجى توضيح الميزانية وجدول التنفيذ.',
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Accepted,
            'submitted_at' => now()->subDays(20),
            'decided_at' => now()->subDays(2),
            'decision_note' => 'مشروع ملائم وقابل للتنفيذ.',
        ]);
    }

    public function inProgress(): static
    {
        return $this->accepted()->state(fn (array $attributes): array => ['status' => ProjectStatus::InProgress]);
    }

    public function completed(): static
    {
        return $this->accepted()->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Completed,
            'completed_at' => now()->subDay(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ProjectStatus::Rejected,
            'submitted_at' => now()->subDays(20),
            'decided_at' => now()->subDays(2),
            'decision_note' => 'المشروع خارج نطاق البرنامج.',
        ]);
    }

    public function public(): static
    {
        return $this->state(fn (array $attributes): array => ['is_public' => true]);
    }

    public function votingOpen(): static
    {
        return $this->state(fn (array $attributes): array => [
            'voting_starts_at' => now()->subDay(),
            'voting_ends_at' => now()->addDays(7),
        ]);
    }

    public function votingClosed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'voting_starts_at' => now()->subDays(10),
            'voting_ends_at' => now()->subDay(),
        ]);
    }
}

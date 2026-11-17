<?php

namespace Database\Factories;

use App\Enums\ReviewRecommendation;
use App\Models\Project;
use App\Models\ProjectReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectReview>
 */
class ProjectReviewFactory extends Factory
{
    /**
     * A pending (unscored) review of a new project; set `reviewer_id` for the reviewer.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory()->underReview(),
            'reviewer_id' => null,
            'assigned_by' => null,
            'scores' => null,
            'total' => null,
            'recommendation' => null,
            'public_comment' => null,
            'private_comment' => null,
            'submitted_at' => null,
        ];
    }

    /**
     * Submitted with every criterion at 4 (total 80) and an "accept" recommendation.
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'scores' => ['relevance' => 4, 'feasibility' => 4, 'impact' => 4, 'innovation' => 4, 'sustainability' => 4],
            'total' => '80.00',
            'recommendation' => ReviewRecommendation::Accept,
            'public_comment' => 'مشروع واضح الأهداف، ننصح بتدقيق الميزانية.',
            'private_comment' => 'الفريق جادّ والمشروع قابل للتنفيذ.',
            'submitted_at' => now()->subDay(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An open report of a new post by default. The institution is copied from the target (ContentReport::booted()).
 *
 * @extends Factory<ContentReport>
 */
class ContentReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reportable_type' => (new Post)->getMorphClass(),
            'reportable_id' => Post::factory(),
            'user_id' => User::factory()->student(),
            'reason' => ReportReason::Spam,
            'details' => null,
            'status' => ReportStatus::Open,
        ];
    }

    /**
     * A report of the given target (and reporter).
     */
    public function against(Post|Comment $target, ?User $reporter = null): static
    {
        return $this->state(fn (array $attributes): array => array_filter([
            'reportable_type' => $target->getMorphClass(),
            'reportable_id' => $target->getKey(),
            'user_id' => $reporter?->getKey(),
        ], fn (mixed $value): bool => $value !== null));
    }

    public function resolved(ReportStatus $status = ReportStatus::Dismissed, ?User $by = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => $status,
            'resolved_by' => $by?->getKey(),
            'resolved_at' => now(),
        ]);
    }
}

<?php

namespace Database\Factories;

use App\Enums\MfiStage;
use App\Enums\StageSubmissionStatus;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MfiStageSubmission>
 */
class MfiStageSubmissionFactory extends Factory
{
    /**
     * A pending submission of the idea stage.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mfi_journey_id' => MfiJourney::factory(),
            'stage' => MfiStage::Idea,
            'notes' => 'أنهيت صياغة الفكرة ونموذج العمل الأولي، وأرفقت ملخص المقابلات مع الزبائن المحتملين.',
            'status' => StageSubmissionStatus::Pending,
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_note' => null,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StageSubmissionStatus::Approved,
            'reviewed_at' => now()->subDay(),
            'review_note' => 'عمل جيد، يمكنك الانتقال إلى المرحلة التالية.',
        ]);
    }

    public function returned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => StageSubmissionStatus::Returned,
            'reviewed_at' => now()->subDay(),
            'review_note' => 'يرجى إضافة نتائج التحقق من السوق.',
        ]);
    }
}

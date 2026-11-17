<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Enums\NewsletterIssueStatus;
use App\Models\NewsletterIssue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An Arabic draft issue; sent() gives the counts of a finished send.
 *
 * @extends Factory<NewsletterIssue>
 */
class NewsletterIssueFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject' => 'جديد المسؤولية الاجتماعية الجزائرية لهذا الشهر',
            'body' => '<p>إليكم أبرز أنشطة المنصة ومبادرات الطلبة خلال هذا الشهر.</p>',
            'locale' => Locale::Ar,
            'status' => NewsletterIssueStatus::Draft,
            'recipients_count' => 0,
            'sent_count' => 0,
            'failed_count' => 0,
        ];
    }

    public function locale(Locale $locale): static
    {
        return $this->state(fn (array $attributes): array => ['locale' => $locale]);
    }

    public function sent(int $recipients = 2): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => NewsletterIssueStatus::Sent,
            'recipients_count' => $recipients,
            'sent_count' => $recipients,
            'failed_count' => 0,
            'started_at' => now()->subHour(),
            'finished_at' => now()->subMinutes(50),
        ]);
    }
}

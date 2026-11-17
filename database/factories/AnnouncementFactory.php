<?php

namespace Database\Factories;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Models\Announcement;
use App\Models\Institution;
use App\Models\Space;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * An active announcement of the primary institution, for everyone, already sent.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        /** @var array{0: string, 1: string} $announcement */
        $announcement = fake()->randomElement([
            ['تمديد آجال التسجيل في المبادرات التطوعية', '<p>نُعلم الطلبة أنّ آجال التسجيل في المبادرات التطوعية مُدّدت إلى نهاية الشهر.</p>'],
            ['يوم مفتوح حول المسؤولية الاجتماعية', '<p>تنظّم الجامعة يومًا مفتوحًا للتعريف بمشاريع المسؤولية الاجتماعية في قاعة المحاضرات الكبرى.</p>'],
            ['تحديث ميثاق استعمال المنصة', '<p>يُرجى الاطّلاع على الصيغة الجديدة لميثاق استعمال المنصة.</p>'],
        ]);

        return [
            'institution_id' => fn (): int => Institution::primaryId(),
            'author_id' => null,
            'title' => $announcement[0],
            'body' => $announcement[1],
            'priority' => AnnouncementPriority::Normal,
            'audience' => AnnouncementAudience::All,
            'audience_roles' => null,
            'audience_levels' => null,
            'requires_acknowledgement' => false,
            'publish_at' => now()->subDay(),
            'expires_at' => null,
            'notified_at' => now()->subDay(),
        ];
    }

    /**
     * A national announcement (no institution).
     */
    public function national(): static
    {
        return $this->state(fn (array $attributes): array => ['institution_id' => null]);
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => ['institution_id' => $institution->getKey()]);
    }

    /**
     * Targeted at the active members of one space (of the space's institution).
     */
    public function forSpace(Space $space): static
    {
        return $this->state(fn (array $attributes): array => [
            'institution_id' => $space->institution_id,
            'audience' => AnnouncementAudience::Space,
            'space_id' => $space->getKey(),
        ]);
    }

    public function urgent(): static
    {
        return $this->state(fn (array $attributes): array => ['priority' => AnnouncementPriority::Urgent]);
    }

    /**
     * Published tomorrow, not sent yet.
     */
    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => ['publish_at' => now()->addDay(), 'notified_at' => null]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => ['publish_at' => now()->subDays(10), 'expires_at' => now()->subDay()]);
    }

    public function requiringAck(): static
    {
        return $this->state(fn (array $attributes): array => ['requires_acknowledgement' => true]);
    }
}

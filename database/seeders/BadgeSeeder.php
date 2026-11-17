<?php

namespace Database\Seeders;

use App\Enums\BadgeMetric;
use App\Models\Badge;
use Illuminate\Database\Seeder;

/**
 * Default badge catalogue (Phase 8 contract §12, ADR P8-I), in every environment: created by key when missing (trashed
 * included), never overwriting what administrators changed afterwards.
 */
class BadgeSeeder extends Seeder
{
    /**
     * key => [name {ar, fr, en}, description {ar, fr, en}, icon, color, metric, threshold].
     *
     * @var array<string, array{0: array<string, string>, 1: array<string, string>, 2: string, 3: string, 4: BadgeMetric|null, 5: int|null}>
     */
    public const array BADGES = [
        'active_participant' => [
            ['ar' => 'المشارك النشيط', 'fr' => 'Participant actif', 'en' => 'Active participant'],
            ['ar' => 'حضر خمس فعاليات على الأقل.', 'fr' => 'A assisté à au moins cinq événements.', 'en' => 'Attended at least five events.'],
            'OutlinedCalendarDays', 'info', BadgeMetric::EventsAttended, 5,
        ],
        'dedicated_volunteer' => [
            ['ar' => 'المتطوع المثابر', 'fr' => 'Bénévole assidu', 'en' => 'Dedicated volunteer'],
            ['ar' => 'أتمّ عشرين ساعة تطوع معتمدة.', 'fr' => 'A effectué vingt heures de bénévolat validées.', 'en' => 'Completed twenty approved volunteer hours.'],
            'OutlinedHandRaised', 'success', BadgeMetric::VolunteerHours, 20,
        ],
        'initiator' => [
            ['ar' => 'صاحب المبادرة', 'fr' => 'Porteur d’initiative', 'en' => 'Initiator'],
            ['ar' => 'شارك في مشروع قبلته اللجنة.', 'fr' => 'Membre d’un projet accepté par le comité.', 'en' => 'Member of a project accepted by the committee.'],
            'OutlinedLightBulb', 'warning', BadgeMetric::ProjectsAccepted, 1,
        ],
        'inspiring_answerer' => [
            ['ar' => 'المجيب الملهم', 'fr' => 'Réponse inspirante', 'en' => 'Inspiring answerer'],
            ['ar' => 'اختيرت إجاباته أفضل إجابة ثلاث مرات.', 'fr' => 'Trois de ses réponses ont été choisies comme meilleures réponses.', 'en' => 'Three of their answers were chosen as best answers.'],
            'OutlinedChatBubbleLeftRight', 'primary', BadgeMetric::BestAnswers, 3,
        ],
        'csr_star' => [
            ['ar' => 'نجم المسؤولية الاجتماعية', 'fr' => 'Étoile de la responsabilité sociale', 'en' => 'Social responsibility star'],
            ['ar' => 'جمع ثلاثمئة نقطة على الأقل.', 'fr' => 'A cumulé au moins trois cents points.', 'en' => 'Earned at least three hundred points.'],
            'OutlinedStar', 'warning', BadgeMetric::TotalPoints, 300,
        ],
        'asr_ambassador' => [
            ['ar' => 'سفير ASR', 'fr' => 'Ambassadeur ASR', 'en' => 'ASR ambassador'],
            ['ar' => 'تُمنح يدويًا لمن يمثّل المنصة ويعرّف بها.', 'fr' => 'Attribué manuellement aux membres qui représentent la plateforme.', 'en' => 'Awarded manually to members who represent the platform.'],
            'OutlinedMegaphone', 'danger', null, null,
        ],
    ];

    public function run(): void
    {
        $order = 0;

        foreach (self::BADGES as $key => [$name, $description, $icon, $color, $metric, $threshold]) {
            $order += 10;

            if (Badge::withTrashed()->where('key', $key)->exists()) {
                continue;
            }

            Badge::query()->create([
                'key' => $key,
                'name' => $name,
                'description' => $description,
                'icon' => $icon,
                'color' => $color,
                'metric' => $metric,
                'threshold' => $threshold,
                'is_active' => true,
                'sort_order' => $order,
            ]);
        }
    }
}

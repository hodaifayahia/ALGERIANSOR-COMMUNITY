<?php

namespace Database\Seeders;

use App\Enums\Locale;
use App\Enums\NewsCategory;
use App\Enums\NewsletterIssueStatus;
use App\Models\NewsletterIssue;
use App\Models\NewsPost;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Demo news articles and newsletter issues (Phase 8 contract §12): demo environments only, idempotent (marker slug),
 * Arabic with French and English titles for the first three. Eight articles: six published (two featured), one
 * scheduled, one draft; no covers. One sent newsletter issue (counts only) and one draft.
 */
class DemoNewsSeeder extends Seeder
{
    public const string MARKER_SLUG = 'launch-of-the-asr-platform';

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoNewsSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            $seeded = DB::transaction(fn (): bool => $this->seed());
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }

        if ($seeded) {
            $this->command?->info('Seeded 8 demo news articles and 2 newsletter issues.');
        }
    }

    protected function seed(): bool
    {
        if (NewsPost::withTrashed()->where('slug', self::MARKER_SLUG)->exists()) {
            $this->command?->info('The demo news already exist: skipping DemoNewsSeeder.');

            return false;
        }

        $authorId = User::query()->withoutGlobalScopes()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['media'])->value('id')
            ?? User::query()->withoutGlobalScopes()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['admin'])->value('id');
        $adminId = User::query()->withoutGlobalScopes()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['admin'])->value('id');
        $now = CarbonImmutable::now();

        foreach ($this->articles($now) as $article) {
            NewsPost::query()->create([...$article, 'author_id' => $authorId]);
        }

        NewsletterIssue::query()->create([
            'subject' => 'جديد المسؤولية الاجتماعية الجزائرية لشهر أكتوبر',
            'body' => '<p>إليكم أبرز ما عرفته المنصة هذا الشهر: إطلاق المنصة رسميًا، وحملة التشجير في الحي الجامعي، وتكريم الطلبة المتطوعين.</p><p>شكرًا لكل من شارك وساهم.</p>',
            'locale' => Locale::Ar,
            'status' => NewsletterIssueStatus::Sent,
            'recipients_count' => 42,
            'sent_count' => 41,
            'failed_count' => 1,
            'created_by' => $adminId,
            'sent_by' => $adminId,
            'started_at' => $now->subDays(20)->setTime(10, 0),
            'finished_at' => $now->subDays(20)->setTime(10, 4),
        ]);

        NewsletterIssue::query()->create([
            'subject' => 'جديد المسؤولية الاجتماعية الجزائرية لشهر نوفمبر',
            'body' => '<p>مسودة: حصيلة الفعاليات والمبادرات التطوعية لهذا الشهر، وموعد يوم عرض المشاريع القادم.</p>',
            'locale' => Locale::Ar,
            'status' => NewsletterIssueStatus::Draft,
            'created_by' => $adminId,
        ]);

        return true;
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function articles(CarbonImmutable $now): array
    {
        $body = fn (string ...$paragraphs): array => ['ar' => implode('', array_map(fn (string $text): string => '<p>'.$text.'</p>', $paragraphs))];

        return [
            [
                'slug' => self::MARKER_SLUG,
                'title' => [
                    'ar' => 'إطلاق منصة المسؤولية الاجتماعية الجزائرية بجامعة غرداية',
                    'fr' => 'Lancement de la plateforme de la responsabilité sociale algérienne à l’Université de Ghardaïa',
                    'en' => 'Launch of the Algerian Social Responsibility platform at the University of Ghardaïa',
                ],
                'excerpt' => ['ar' => 'منصة تجمع الطلبة والأساتذة والشركاء حول مبادرات المسؤولية الاجتماعية في الجامعة.'],
                'body' => $body(
                    'أطلقت جامعة غرداية بالشراكة مع مجتمع ALGERIANSOR منصة المسؤولية الاجتماعية الجزائرية، فضاءً رقميًا يجمع الطلبة والأساتذة والشركاء.',
                    'تتيح المنصة متابعة الفعاليات والمبادرات التطوعية والمشاريع، وتوثيق ساعات التطوع والاعتراف بجهود المشاركين.',
                ),
                'category' => NewsCategory::Announcement,
                'published_at' => $now->subDays(30),
                'is_featured' => true,
            ],
            [
                'slug' => 'tree-planting-campaign',
                'title' => [
                    'ar' => 'حملة تشجير في الحي الجامعي',
                    'fr' => 'Campagne de plantation d’arbres à la résidence universitaire',
                    'en' => 'Tree-planting campaign at the university residence',
                ],
                'excerpt' => ['ar' => 'غرس أكثر من مئة شجرة بمشاركة الطلبة المتطوعين ونادي البيئة.'],
                'body' => $body(
                    'شارك أكثر من خمسين طالبًا وطالبة في حملة تشجير بالحي الجامعي، غُرست خلالها أكثر من مئة شجرة نخيل وزيتون.',
                    'تندرج الحملة ضمن برنامج الجامعة لحماية البيئة وتحسين إطار الحياة الطلابية.',
                ),
                'category' => NewsCategory::EventRecap,
                'published_at' => $now->subDays(21),
                'is_featured' => true,
            ],
            [
                'slug' => 'partnership-agreement-signed',
                'title' => [
                    'ar' => 'توقيع اتفاقية شراكة مع جمعية الواحة الخضراء',
                    'fr' => 'Signature d’une convention de partenariat avec l’association Oasis Verte',
                    'en' => 'Partnership agreement signed with the Green Oasis association',
                ],
                'excerpt' => ['ar' => 'اتفاقية تفتح للطلبة مجالات جديدة للتطوع في حماية الواحات.'],
                'body' => $body(
                    'وقّعت الجامعة اتفاقية شراكة مع جمعية الواحة الخضراء لتنظيم أنشطة تطوعية مشتركة في حماية الواحات وترشيد استهلاك المياه.',
                ),
                'category' => NewsCategory::Partnership,
                'published_at' => $now->subDays(14),
                'is_featured' => false,
            ],
            [
                'slug' => 'volunteers-honoured',
                'title' => ['ar' => 'تكريم الطلبة المتطوعين في نهاية الموسم'],
                'body' => $body('كرّمت الجامعة الطلبة الأكثر مشاركة في الأعمال التطوعية خلال الموسم، تقديرًا لساعات العمل التي قدّموها لخدمة المجتمع.'),
                'category' => NewsCategory::Achievement,
                'published_at' => $now->subDays(10),
                'is_featured' => false,
            ],
            [
                'slug' => 'local-radio-feature',
                'title' => ['ar' => 'إذاعة غرداية المحلية تستضيف نادي المسؤولية الاجتماعية'],
                'excerpt' => ['ar' => 'حديث عن مبادرات الطلبة وأثرها في الأحياء المجاورة للجامعة.'],
                'body' => $body('استضافت إذاعة غرداية المحلية أعضاء نادي المسؤولية الاجتماعية للحديث عن مبادراتهم في الأحياء المجاورة للجامعة.'),
                'category' => NewsCategory::Press,
                'published_at' => $now->subDays(6),
                'is_featured' => false,
            ],
            [
                'slug' => 'blood-donation-recap',
                'title' => ['ar' => 'حصيلة حملة التبرع بالدم'],
                'excerpt' => ['ar' => 'أكثر من ثمانين متبرعًا في يوم واحد بالتعاون مع مركز حقن الدم.'],
                'body' => $body('نُظّمت حملة للتبرع بالدم بالتعاون مع مركز حقن الدم بغرداية، وشارك فيها أكثر من ثمانين متبرعًا من الطلبة والموظفين.'),
                'category' => NewsCategory::EventRecap,
                'published_at' => $now->subDays(2),
                'is_featured' => false,
            ],
            [
                'slug' => 'pitch-day-announcement',
                'title' => ['ar' => 'موعد يوم عرض المشاريع الطلابية'],
                'excerpt' => ['ar' => 'تعرض الفرق مشاريعها الاجتماعية أمام لجنة من الأساتذة والشركاء.'],
                'body' => $body('تعرض فرق الحاضنة مشاريعها الاجتماعية أمام لجنة من الأساتذة والشركاء، والدعوة مفتوحة لجميع الطلبة.'),
                'category' => NewsCategory::Announcement,
                'published_at' => $now->addDays(5),
                'is_featured' => false,
            ],
            [
                'slug' => 'ramadan-solidarity-draft',
                'title' => ['ar' => 'قافلة التضامن الرمضانية'],
                'body' => $body('مسودة: تفاصيل قافلة التضامن وطرق المشاركة فيها.'),
                'category' => NewsCategory::Other,
                'published_at' => null,
                'is_featured' => false,
            ],
        ];
    }
}

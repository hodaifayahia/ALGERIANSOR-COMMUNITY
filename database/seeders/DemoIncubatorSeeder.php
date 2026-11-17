<?php

namespace Database\Seeders;

use App\Enums\MfiStage;
use App\Enums\PitchCriterion;
use App\Enums\PitchDayStatus;
use App\Enums\Role;
use App\Enums\StageSubmissionStatus;
use App\Models\Institution;
use App\Models\LeanCanvas;
use App\Models\MfiFeedback;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\PitchScore;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Arabic demo MFI data (Phase 7 contract §12; DemoUserSeeder::ENVIRONMENTS only): student@'s journey «تمور الواحة
 * للتصدير» at validation (two canvas versions, mentor teacher@, two feedback items, one pending submission); five other
 * journeys at various stages (one launched, one social enterprise linked to an SRFP project of its student when the
 * projects demo provides one); a closed pitch day «يوم العرض الأول ٢٠٢٦» with four ranked entries and three public
 * winners; a scoring pitch day with teacher@ on the jury. Models only, no notifications, unrestricted, activity log
 * off, idempotent (skipped once student@'s journey exists) and deterministic (dates relative to today).
 */
class DemoIncubatorSeeder extends Seeder
{
    public const string CLOSED_DAY = 'يوم العرض الأول ٢٠٢٦';

    public const string SCORING_DAY = 'يوم العرض الثاني ٢٠٢٦';

    /**
     * venture => [tagline, stage, launched, social enterprise, public].
     *
     * @var array<string, array{0: string, 1: MfiStage, 2: bool, 3: bool, 4: bool}>
     */
    public const array OTHER_JOURNEYS = [
        'حِرَف ميزاب' => ['منصة لبيع منتجات الحرفيين المحليين عبر الإنترنت.', MfiStage::Launch, true, false, true],
        'طاقة الصحراء' => ['حلول شمسية صغيرة لسقي البساتين العائلية.', MfiStage::Pitch, false, false, true],
        'ماء الواحة' => ['تدوير مياه الوضوء لسقي الحدائق الجماعية.', MfiStage::Pitch, false, true, true],
        'دروس الحي' => ['دروس دعم بأسعار رمزية يقدّمها طلبة جامعيون.', MfiStage::Launch, false, false, false],
        'سياحة القصور' => ['جولات سياحية يقودها شباب من قصور وادي ميزاب.', MfiStage::Prototype, false, false, false],
    ];

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoIncubatorSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            $seeded = CurrentInstitution::instance()->runUnrestricted(fn (): bool => DB::transaction(fn (): bool => $this->seed()));
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }

        if ($seeded) {
            $this->command?->info(sprintf('Seeded %d demo MFI journeys and 2 pitch days.', count(self::OTHER_JOURNEYS) + 1));
        }
    }

    protected function seed(): bool
    {
        $institutionId = Institution::primaryId();
        $teacher = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['teacher'])->first();
        $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->first();

        if ($teacher === null || $student === null) {
            $this->command?->warn('DemoIncubatorSeeder skipped: run DemoUserSeeder first.');

            return false;
        }

        if (MfiJourney::withoutGlobalScopes()->where('user_id', $student->getKey())->exists()) {
            $this->command?->info('The demo journeys already exist: skipping DemoIncubatorSeeder.');

            return false;
        }

        $today = CarbonImmutable::today();
        $this->seedMainJourney($institutionId, $student, $teacher, $today);

        $others = User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Student->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->whereNotIn('id', MfiJourney::withoutGlobalScopes()->withTrashed()->select('user_id'))
            ->orderBy('id')
            ->limit(count(self::OTHER_JOURNEYS))
            ->get()
            ->values();

        $journeys = [];
        $index = 0;

        foreach (self::OTHER_JOURNEYS as $venture => [$tagline, $stage, $launched, $social, $public]) {
            $owner = $others->get($index++);

            if ($owner === null) {
                break;
            }

            $journeys[$venture] = $this->seedJourney($institutionId, $owner, $teacher, $venture, $tagline, $stage, $launched, $social, $public, $today);
        }

        $jurors = User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role([Role::Teacher->value, Role::InstitutionAdmin->value])
            ->orderBy('id')
            ->limit(3)
            ->get();

        $entrants = array_values(array_filter([
            $journeys['حِرَف ميزاب'] ?? null,
            $journeys['طاقة الصحراء'] ?? null,
            $journeys['ماء الواحة'] ?? null,
            $journeys['دروس الحي'] ?? null,
        ]));

        $this->seedClosedDay($institutionId, $entrants, $jurors->all(), $today);
        $this->seedScoringDay($institutionId, $teacher, array_slice($entrants, 1, 2), $today);

        return true;
    }

    private function seedMainJourney(int $institutionId, User $student, User $teacher, CarbonImmutable $today): MfiJourney
    {
        $journey = MfiJourney::withoutGlobalScopes()->create([
            'institution_id' => $institutionId,
            'user_id' => $student->getKey(),
            'mentor_id' => $teacher->getKey(),
            'venture_name' => 'تمور الواحة للتصدير',
            'tagline' => 'تصدير تمور غرداية الفاخرة مباشرة من الفلاحين إلى الأسواق الخارجية.',
            'stage' => MfiStage::Validation,
            'is_public' => true,
        ]);

        $blocks = [
            'problem' => 'يبيع فلاحو غرداية تمورهم بأسعار منخفضة للوسطاء، ولا يصلون إلى أسواق التصدير.',
            'customer_segments' => 'المتاجر المتخصصة في أوروبا، والجالية الجزائرية في الخارج.',
            'unique_value_proposition' => 'تمور دقلة نور أصيلة، مُتتبَّعة من البستان إلى المستهلك.',
            'solution' => 'تجميع إنتاج الفلاحين، وفرز التمور وتعبئتها وفق معايير التصدير.',
            'channels' => 'معارض دولية، ومتجر إلكتروني، وشراكات مع موزعين.',
            'revenue_streams' => 'هامش على كل طن مُصدَّر، وعقود توريد سنوية.',
            'cost_structure' => 'التعبئة، والتبريد، والنقل، والشهادات.',
            'key_metrics' => 'عدد الفلاحين المنخرطين، والأطنان المُصدَّرة، وسعر الكيلوغرام للفلاح.',
            'unfair_advantage' => 'علاقة ثقة مع فلاحي الواحة وشبكة الجامعة.',
        ];

        $first = LeanCanvas::query()->forceCreate([
            ...$blocks,
            'customer_segments' => 'الأسر في المدن الكبرى.',
            'mfi_journey_id' => $journey->getKey(),
            'version' => 1,
            'author_id' => $student->getKey(),
            'created_at' => $today->subDays(40),
        ]);

        LeanCanvas::query()->forceCreate([
            ...$blocks,
            'mfi_journey_id' => $journey->getKey(),
            'version' => 2,
            'author_id' => $student->getKey(),
            'created_at' => $today->subDays(12),
        ]);

        MfiStageSubmission::query()->create([
            'mfi_journey_id' => $journey->getKey(),
            'stage' => MfiStage::Idea,
            'notes' => 'أنهيت نموذج العمل المرن، وحددت المشكلة والحل والقيمة المضافة.',
            'status' => StageSubmissionStatus::Approved,
            'reviewed_by' => $teacher->getKey(),
            'reviewed_at' => $today->subDays(30),
            'review_note' => 'عمل جيد، انتقل إلى التحقق مع الزبائن.',
        ]);

        MfiStageSubmission::query()->create([
            'mfi_journey_id' => $journey->getKey(),
            'stage' => MfiStage::Validation,
            'notes' => 'أجريت مقابلات مع خمسة عشر فلاحًا وثلاثة موزعين، وأكد أغلبهم الحاجة إلى قناة تصدير مباشرة.',
            'status' => StageSubmissionStatus::Pending,
        ]);

        MfiFeedback::query()->forceCreate([
            'mfi_journey_id' => $journey->getKey(),
            'author_id' => $teacher->getKey(),
            'lean_canvas_id' => $first->getKey(),
            'body' => 'حدِّد شريحة الزبائن بدقة أكبر: من سيشتري أولًا؟',
            'created_at' => $today->subDays(35),
            'updated_at' => $today->subDays(35),
        ]);

        MfiFeedback::query()->forceCreate([
            'mfi_journey_id' => $journey->getKey(),
            'author_id' => $teacher->getKey(),
            'body' => 'التحسن واضح في النسخة الثانية. ابدأ بمقابلات الموزعين هذا الأسبوع.',
            'created_at' => $today->subDays(10),
            'updated_at' => $today->subDays(10),
        ]);

        return $journey;
    }

    private function seedJourney(int $institutionId, User $owner, User $teacher, string $venture, string $tagline, MfiStage $stage, bool $launched, bool $social, bool $public, CarbonImmutable $today): MfiJourney
    {
        $projectId = $social
            ? Project::withoutGlobalScopes()
                ->where('institution_id', $institutionId)
                ->whereIn('id', ProjectMember::query()->where('user_id', $owner->getKey())->select('project_id'))
                ->value('id')
            : null;

        $journey = MfiJourney::withoutGlobalScopes()->create([
            'institution_id' => $institutionId,
            'user_id' => $owner->getKey(),
            'mentor_id' => $teacher->getKey(),
            'project_id' => $projectId,
            'venture_name' => $venture,
            'tagline' => $tagline,
            'stage' => $stage,
            'is_social_enterprise' => $social,
            'is_public' => $public,
            'launched_at' => $launched ? $today->subDays(5) : null,
        ]);

        LeanCanvas::query()->forceCreate([
            'mfi_journey_id' => $journey->getKey(),
            'version' => 1,
            'problem' => 'مشكلة حقيقية يعيشها سكان وادي ميزاب يوميًا.',
            'customer_segments' => 'سكان غرداية والزوار.',
            'unique_value_proposition' => $tagline,
            'solution' => 'حل محلي بسيط وبتكلفة معقولة.',
            'author_id' => $owner->getKey(),
            'created_at' => $today->subDays(60),
        ]);

        return $journey;
    }

    /**
     * @param  list<MfiJourney>  $entrants
     * @param  list<User>  $jurors
     */
    private function seedClosedDay(int $institutionId, array $entrants, array $jurors, CarbonImmutable $today): void
    {
        $day = PitchDay::withoutGlobalScopes()->create([
            'institution_id' => $institutionId,
            'title' => self::CLOSED_DAY,
            'description' => 'أول يوم عرض لمشاريع الطلبة أمام لجنة تحكيم من الأساتذة.',
            'held_on' => $today->subDays(20),
            'status' => PitchDayStatus::Closed,
            'winners_count' => 3,
            'closed_at' => $today->subDays(19),
        ]);

        foreach ($jurors as $juror) {
            $day->jurors()->attach($juror->getKey(), ['created_at' => $today->subDays(30)]);
        }

        $averages = [92.0, 84.0, 76.0, 60.0];

        foreach ($entrants as $position => $journey) {
            $entry = PitchEntry::query()->create([
                'pitch_day_id' => $day->getKey(),
                'mfi_journey_id' => $journey->getKey(),
                'average_score' => $averages[$position] ?? null,
                'rank' => $position + 1,
                'is_winner' => $position < 3,
            ]);

            $score = (int) round(($averages[$position] ?? 60.0) / 20);

            foreach ($jurors as $juror) {
                PitchScore::query()->create([
                    'pitch_entry_id' => $entry->getKey(),
                    'juror_id' => $juror->getKey(),
                    'scores' => array_fill_keys(array_map(fn (PitchCriterion $criterion): string => $criterion->value, PitchCriterion::cases()), $score),
                    'total' => $averages[$position] ?? 60.0,
                ]);
            }
        }
    }

    /**
     * @param  list<MfiJourney>  $entrants
     */
    private function seedScoringDay(int $institutionId, User $teacher, array $entrants, CarbonImmutable $today): void
    {
        $day = PitchDay::withoutGlobalScopes()->create([
            'institution_id' => $institutionId,
            'title' => self::SCORING_DAY,
            'description' => 'يوم العرض الثاني لمشاريع الاحتضان.',
            'held_on' => $today,
            'status' => PitchDayStatus::Scoring,
            'winners_count' => 3,
        ]);

        $day->jurors()->attach($teacher->getKey(), ['created_at' => $today->subDays(3)]);

        foreach ($entrants as $journey) {
            PitchEntry::query()->create([
                'pitch_day_id' => $day->getKey(),
                'mfi_journey_id' => $journey->getKey(),
            ]);
        }
    }
}

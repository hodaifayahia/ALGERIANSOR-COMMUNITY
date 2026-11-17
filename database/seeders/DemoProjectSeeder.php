<?php

namespace Database\Seeders;

use App\Enums\ProjectCategory;
use App\Enums\ProjectMemberRole;
use App\Enums\ProjectStatus;
use App\Enums\ReviewRecommendation;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Institution;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectReview;
use App\Models\ProjectVote;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Projects\RubricScorer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Arabic demo SRFP projects (Phase 7 contract §12; DemoUserSeeder::ENVIRONMENTS only): eight projects of the demo
 * institution covering every status. student@ leads the one under review (two reviews: teacher@ submitted, another
 * teacher pending); one accepted project has open voting, the completed one closed voting with votes; three showcased
 * projects are public. Models only, no notifications, unrestricted, activity log off, idempotent (skipped when the
 * first project exists) and deterministic (dates relative to today).
 */
class DemoProjectSeeder extends Seeder
{
    /**
     * title => spec. `lead`: 'student' (student@) or the index of another demo student; `members`: indexes of other
     * demo students; `voting`: open|closed|null; `votes`: number of votes from students outside the team.
     *
     * @var array<string, array{category: ProjectCategory, status: ProjectStatus, public: bool, lead: string|int, members: list<int|string>, causes: list<string>, summary: string, voting: string|null, votes: int}>
     */
    public const array PROJECTS = [
        'تدوير النفايات البلاستيكية في قصور غرداية' => [
            'category' => ProjectCategory::Environment, 'status' => ProjectStatus::UnderReview, 'public' => false,
            'lead' => 'student', 'members' => [0, 1], 'causes' => ['sdg-12', 'sdg-11'], 'voting' => null, 'votes' => 0,
            'summary' => 'جمع النفايات البلاستيكية في قصور سهل وادي ميزاب وفرزها وتحويلها إلى منتجات مفيدة بمشاركة سكان القصور.',
        ],
        'منصة دعم مدرسي لتلاميذ الأحياء الهشة' => [
            'category' => ProjectCategory::Education, 'status' => ProjectStatus::Accepted, 'public' => true,
            'lead' => 2, 'members' => [3], 'causes' => ['sdg-4'], 'voting' => 'open', 'votes' => 3,
            'summary' => 'منصة رقمية بسيطة وحصص حضورية يقدّم فيها طلبة الجامعة دروس دعم مجانية لتلاميذ الأحياء الهشة.',
        ],
        'ترشيد استهلاك مياه السقي في الواحة' => [
            'category' => ProjectCategory::Environment, 'status' => ProjectStatus::Completed, 'public' => true,
            'lead' => 4, 'members' => [5, 6], 'causes' => ['sdg-6', 'oasis-palm-grove-preservation'], 'voting' => 'closed', 'votes' => 5,
            'summary' => 'تركيب أنظمة سقي بالتقطير في بساتين نموذجية وتدريب الفلاحين على جدولة السقي للحفاظ على مياه الواحة.',
        ],
        'محو الأمية الرقمية لكبار السن' => [
            'category' => ProjectCategory::Digital, 'status' => ProjectStatus::InProgress, 'public' => true,
            'lead' => 7, 'members' => [8], 'causes' => ['sdg-4', 'sdg-10'], 'voting' => null, 'votes' => 0,
            'summary' => 'ورشات أسبوعية لتعليم كبار السن استعمال الهاتف الذكي والخدمات الإدارية الإلكترونية بأمان.',
        ],
        'تقرير المسؤولية الاجتماعية لمؤسسات وادي ميزاب' => [
            'category' => ProjectCategory::CsrAccounting, 'status' => ProjectStatus::Submitted, 'public' => false,
            'lead' => 9, 'members' => [], 'causes' => ['sdg-8', 'sdg-12'], 'voting' => null, 'votes' => 0,
            'summary' => 'إعداد نموذج تقرير مبسّط لمحاسبة المسؤولية الاجتماعية ومرافقة مؤسسات محلية صغيرة في تطبيقه.',
        ],
        'حديقة جماعية في الحي الجامعي' => [
            'category' => ProjectCategory::Environment, 'status' => ProjectStatus::Draft, 'public' => false,
            'lead' => 1, 'members' => ['student'], 'causes' => [], 'voting' => null, 'votes' => 0,
            'summary' => 'تهيئة حديقة يزرعها الطلبة المقيمون ويعتنون بها، تُستعمل خضرها في مطعم الحي الجامعي.',
        ],
        'قافلة توعية صحية في المناطق النائية' => [
            'category' => ProjectCategory::Health, 'status' => ProjectStatus::NeedsChanges, 'public' => false,
            'lead' => 3, 'members' => [0], 'causes' => ['sdg-3'], 'voting' => null, 'votes' => 0,
            'summary' => 'قافلة يشارك فيها طلبة وأطباء متطوعون للتوعية بأمراض السكري والضغط في القرى البعيدة عن المراكز الصحية.',
        ],
        'أرشيف رقمي للتراث المزابي' => [
            'category' => ProjectCategory::Culture, 'status' => ProjectStatus::Rejected, 'public' => false,
            'lead' => 5, 'members' => [], 'causes' => ['sdg-11'], 'voting' => null, 'votes' => 0,
            'summary' => 'رقمنة الوثائق والصور القديمة لدى العائلات والجمعيات وإتاحتها في أرشيف إلكتروني منظم.',
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoProjectSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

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
            $this->command?->info(sprintf('Seeded %d demo SRFP projects.', count(self::PROJECTS)));
        }
    }

    protected function seed(): bool
    {
        $institutionId = Institution::primaryId();

        if (Project::withoutGlobalScopes()->where('institution_id', $institutionId)->where('title', array_key_first(self::PROJECTS))->exists()) {
            $this->command?->info('The demo projects already exist: skipping DemoProjectSeeder.');

            return false;
        }

        $teacher = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['teacher'])->first();
        $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->first();
        $admin = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['institution_admin'])->first();
        $otherTeacher = User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Teacher->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->orderBy('id')
            ->first();
        $others = User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Student->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->orderBy('id')
            ->limit(16)
            ->get()
            ->values();

        if (! $teacher instanceof User || ! $student instanceof User || ! $otherTeacher instanceof User || $others->count() < 16) {
            $this->command?->warn('DemoProjectSeeder skipped: run DemoUserSeeder first (demo teachers and students are missing).');

            return false;
        }

        $today = CarbonImmutable::today()->setTime(10, 0);
        $voters = $others->slice(10)->values();
        $position = 0;

        foreach (self::PROJECTS as $title => $spec) {
            $position++;
            $lead = $spec['lead'] === 'student' ? $student : $others[(int) $spec['lead']];
            $status = $spec['status'];
            $submittedAt = $status === ProjectStatus::Draft ? null : $today->subDays(30 - $position);
            $decided = in_array($status, [ProjectStatus::NeedsChanges, ProjectStatus::Accepted, ProjectStatus::InProgress, ProjectStatus::Completed, ProjectStatus::Rejected], true);

            $project = Project::withoutGlobalScopes()->create([
                'institution_id' => $institutionId,
                'lead_id' => $lead->id,
                'title' => $title,
                'summary' => $spec['summary'],
                'problem' => 'تعاني الفئة المستهدفة من غياب حلول محلية مستدامة لهذه المشكلة، رغم وجود طاقات طلابية مستعدة للمساعدة.',
                'target_community' => 'سكان ولاية غرداية المعنيون بالمشروع',
                'solution' => 'فريق طلابي ينظم أنشطة دورية بالتعاون مع الجمعيات المحلية ويقيس أثرها كل ثلاثة أشهر.',
                'category' => $spec['category'],
                'budget_estimate' => (string) (80000 + 20000 * $position).'.00',
                'duration_months' => 3 + $position % 6,
                'required_support' => 'تأطير من أستاذ ودعم لوجستي من الجامعة.',
                'status' => $status,
                'submitted_at' => $submittedAt,
                'decided_at' => $decided ? $today->subDays(10 - $position % 5) : null,
                'decided_by' => $decided ? $admin?->id : null,
                'decision_note' => match ($status) {
                    ProjectStatus::NeedsChanges => 'يرجى توضيح الميزانية التفصيلية وجدول القوافل.',
                    ProjectStatus::Rejected => 'المشروع خارج نطاق البرنامج في دورته الحالية.',
                    ProjectStatus::Accepted, ProjectStatus::InProgress, ProjectStatus::Completed => 'مشروع ملائم وقابل للتنفيذ.',
                    default => null,
                },
                'is_public' => $spec['public'],
                'voting_starts_at' => match ($spec['voting']) {
                    'open' => $today->subDays(2),
                    'closed' => $today->subDays(20),
                    default => null,
                },
                'voting_ends_at' => match ($spec['voting']) {
                    'open' => $today->addDays(12),
                    'closed' => $today->subDays(6),
                    default => null,
                },
                'completed_at' => $status === ProjectStatus::Completed ? $today->subDays(3) : null,
            ]);

            $project->causes()->sync(Cause::withoutGlobalScopes()->whereIn('slug', $spec['causes'])->pluck('id')->all());

            $this->addMember($project, $lead, ProjectMemberRole::Lead, $today->subDays(40));

            foreach ($spec['members'] as $member) {
                $this->addMember($project, $member === 'student' ? $student : $others[(int) $member], ProjectMemberRole::Member, $today->subDays(35));
            }

            $this->addReviews($project, $status, $teacher, $otherTeacher, $admin, $position);

            foreach ($voters->take($spec['votes']) as $voter) {
                ProjectVote::query()->forceCreate([
                    'project_id' => $project->id,
                    'user_id' => $voter->id,
                    'created_at' => $today->subDays(1),
                ]);
            }
        }

        return true;
    }

    private function addMember(Project $project, User $user, ProjectMemberRole $role, CarbonImmutable $joinedAt): void
    {
        ProjectMember::query()->create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'role' => $role,
            'joined_at' => $joinedAt,
        ]);
    }

    /**
     * Under review: teacher@ submitted, another teacher pending; decided projects: one submitted review by teacher@.
     */
    private function addReviews(Project $project, ProjectStatus $status, User $teacher, User $otherTeacher, ?User $admin, int $position): void
    {
        if (in_array($status, [ProjectStatus::Draft, ProjectStatus::Submitted], true)) {
            return;
        }

        $scorer = app(RubricScorer::class);
        $scores = collect(['relevance', 'feasibility', 'impact', 'innovation', 'sustainability'])
            ->mapWithKeys(fn (string $criterion, int $index): array => [$criterion => $status === ProjectStatus::Rejected ? 2 + $index % 2 : 3 + ($index + $position) % 3])
            ->all();

        ProjectReview::query()->create([
            'project_id' => $project->id,
            'reviewer_id' => $teacher->id,
            'assigned_by' => $admin?->id,
            'scores' => $scores,
            'total' => $scorer->projectTotal($scores),
            'recommendation' => match ($status) {
                ProjectStatus::Rejected => ReviewRecommendation::Reject,
                ProjectStatus::NeedsChanges, ProjectStatus::UnderReview => ReviewRecommendation::Revise,
                default => ReviewRecommendation::Accept,
            },
            'public_comment' => 'فكرة جيدة وواضحة، ننصح بتدقيق الميزانية وتحديد مؤشرات لقياس الأثر.',
            'private_comment' => 'الفريق متحمس، لكن خطة التمويل تحتاج متابعة.',
            'submitted_at' => CarbonImmutable::today()->subDays(12),
        ]);

        if ($status === ProjectStatus::UnderReview) {
            ProjectReview::query()->create([
                'project_id' => $project->id,
                'reviewer_id' => $otherTeacher->id,
                'assigned_by' => $admin?->id,
            ]);
        }
    }
}

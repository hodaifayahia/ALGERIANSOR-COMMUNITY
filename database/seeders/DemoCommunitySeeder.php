<?php

namespace Database\Seeders;

use App\Enums\ClubOffice;
use App\Enums\PostType;
use App\Enums\ReactionType;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\Role;
use App\Enums\SpaceAccess;
use App\Enums\SpaceKind;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Institution;
use App\Models\PollOption;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Arabic demo community of the primary institution (Phase 4 contract §13; local, testing and demo environments only):
 * four spaces (two open, one on request, one by invitation) and two clubs with their officers, eighteen posts of every
 * type (a pinned reflection by teacher@, an answered question, link resources, an open and a closed poll with votes),
 * comments with replies, reactions, and for student@ bookmarks, a pending request and an invitation; one open report
 * and one post hidden automatically after three reports.
 *
 * Written with models only (no services, so no notifications), unrestricted, with the activity log off. Deterministic:
 * the members are the first demo teachers and students by id and every text is fixed. Skips when the first demo
 * space exists, or when the demo accounts are missing (DemoUserSeeder runs first).
 */
class DemoCommunitySeeder extends Seeder
{
    public const string MARKER_SPACE = 'المسؤولية الاجتماعية في الجامعة';

    /**
     * Spaces by key. Members are referenced as `teacher` / `student` (the named demo accounts), `tN` (N-th other
     * demo teacher) or `sN` (N-th other demo student). `student` gives student@'s status in the space.
     *
     * @var array<string, array{name: string, kind: string, access: string, days: int, owner: string, description: string, rules: string, moderators: list<string>, members: list<string>, pending?: list<string>, invited?: list<string>, officers?: array<string, string>, student?: string}>
     */
    public const array SPACES = [
        'social' => [
            'name' => self::MARKER_SPACE,
            'kind' => 'community',
            'access' => 'open',
            'days' => 90,
            'owner' => 'teacher',
            'description' => 'فضاء مفتوح لتبادل الأفكار والتجارب حول مبادرات المسؤولية الاجتماعية داخل الجامعة وخارجها.',
            'rules' => 'الاحترام المتبادل، والتحقق من المعلومات قبل نشرها، والابتعاد عن الإعلانات التجارية.',
            'moderators' => ['s0'],
            'members' => ['s1', 's2', 's3', 's4', 's5', 's6', 's7', 's8', 's9', 's10', 's11'],
            'student' => 'active',
        ],
        'volunteer' => [
            'name' => 'التطوع في غرداية',
            'kind' => 'community',
            'access' => 'open',
            'days' => 80,
            'owner' => 't0',
            'description' => 'نتعرّف هنا على فرص التطوع في ولاية غرداية، وننسّق الحملات، ونتقاسم ما تعلّمناه منها.',
            'rules' => 'نُعلن عن الحملات بتاريخها ومكانها، ونحترم خصوصية المستفيدين فلا ننشر صورهم دون إذن.',
            'moderators' => ['s12'],
            'members' => ['s13', 's14', 's15', 's16', 's17', 's18', 's19', 's20', 's1', 's2'],
            'student' => 'active',
        ],
        'environment' => [
            'name' => 'البيئة والتنمية المستدامة',
            'kind' => 'community',
            'access' => 'request',
            'days' => 70,
            'owner' => 't1',
            'description' => 'نقاشات حول حماية الواحات وترشيد استهلاك المياه والطاقات المتجددة في الجنوب.',
            'rules' => 'نستند في النقاش إلى مصادر موثوقة، ونقترح حلولًا قابلة للتطبيق في محيطنا.',
            'moderators' => ['s21'],
            'members' => ['s22', 's23', 's24', 's25', 's26'],
            'pending' => ['s27'],
            'student' => 'pending',
        ],
        'research' => [
            'name' => 'فريق البحث في الأثر الاجتماعي',
            'kind' => 'community',
            'access' => 'invite',
            'days' => 60,
            'owner' => 'teacher',
            'description' => 'فضاء عمل خاص بفريق يدرس أثر المبادرات الطلابية على المجتمع المحلي.',
            'rules' => 'تبقى البيانات والنتائج الأولية داخل الفريق إلى حين نشرها رسميًا.',
            'moderators' => [],
            'members' => ['s28', 's29', 's30'],
            'invited' => ['s31'],
            'student' => 'invited',
        ],
        'club_environment' => [
            'name' => 'نادي البيئة والواحات',
            'kind' => 'club',
            'access' => 'request',
            'days' => 85,
            'owner' => 't2',
            'description' => 'نادٍ طلابي ينظّم حملات التشجير وتنظيف الواحات وأيامًا تحسيسية حول البيئة.',
            'rules' => 'الالتزام بمواعيد الأنشطة، والإبلاغ المسبق عن الغياب، واحترام قرارات مكتب النادي.',
            'moderators' => [],
            'members' => ['s32', 's33', 's34', 's35', 's36', 's37'],
            'pending' => ['s38'],
            'officers' => ['president' => 's32', 'secretary' => 's33', 'treasurer' => 's34'],
            'student' => 'active',
        ],
        'club_media' => [
            'name' => 'نادي الإعلام الجامعي',
            'kind' => 'club',
            'access' => 'request',
            'days' => 50,
            'owner' => 't3',
            'description' => 'نادٍ يغطّي أنشطة الجامعة ويدرّب أعضاءه على كتابة الخبر والتصوير والتحرير.',
            'rules' => 'لا يُنشر أي خبر قبل مراجعته من الكاتب العام للنادي.',
            'moderators' => [],
            'members' => ['s3', 's13', 's39', 's4', 's5'],
            'officers' => ['president' => 's3', 'secretary' => 's13', 'treasurer' => 's39'],
        ],
    ];

    /**
     * Posts, oldest first (`hours` ago). Every author is an active member of the space.
     *
     * @var list<array{space: string, author: string, type: string, hours: int, title?: string, body?: string, link?: string, pinned?: bool, options?: list<string>, multiple?: bool, closes_in_days?: int, hidden?: bool, report?: string}>
     */
    public const array POSTS = [
        [
            'space' => 'social', 'author' => 'teacher', 'type' => 'reflection', 'hours' => 480, 'pinned' => true,
            'title' => 'ما تعلّمته من أول مبادرة تطوعية مع طلبتي',
            'body' => '<p>حين خرجنا أول مرة لتنظيف ساحة الحي القديم، ظننت أن الهدف هو النظافة وحدها. لكن الطلبة عادوا بأسئلة عن المسؤولية والمواطنة لم تطرحها أي محاضرة.</p><p>تعلّمت أن <strong>التجربة الميدانية</strong> تفتح نقاشًا لا تفتحه القاعة، وأن علينا أن نخصّص وقتًا بعد كل نشاط للتأمل فيه معًا.</p>',
        ],
        [
            'space' => 'social', 'author' => 'student', 'type' => 'question', 'hours' => 430,
            'title' => 'كيف نقيس أثر مبادرة اجتماعية في الحي؟',
            'body' => '<p>نظّمنا ثلاث حملات توعوية هذا الفصل، ونريد أن نعرف هل أحدثت فرقًا فعلًا. ما المؤشرات البسيطة التي يمكن أن نعتمدها؟</p>',
        ],
        [
            'space' => 'social', 'author' => 's1', 'type' => 'discussion', 'hours' => 400,
            'body' => '<p>أقترح أن نخصّص يوم الخميس الأخير من كل شهر لنشاط مشترك بين الأقسام. ما رأيكم؟</p>',
        ],
        [
            'space' => 'social', 'author' => 's0', 'type' => 'resource', 'hours' => 360,
            'title' => 'دليل أهداف التنمية المستدامة',
            'body' => '<p>مرجع مفيد لربط مبادراتنا بأهداف التنمية المستدامة السبعة عشر.</p>',
            'link' => 'https://www.un.org/sustainabledevelopment/ar/',
        ],
        [
            'space' => 'social', 'author' => 'teacher', 'type' => 'poll', 'hours' => 300,
            'title' => 'أيّ موضوع تفضّلون للقاء الشهري القادم؟',
            'options' => ['ترشيد استهلاك المياه', 'التطوع في المستشفيات', 'محو الأمية الرقمية', 'دعم التلاميذ في المراجعة'],
            'closes_in_days' => 10,
        ],
        [
            'space' => 'social', 'author' => 'student', 'type' => 'discussion', 'hours' => 200,
            'body' => '<p>شكرًا لكل من شارك في حملة جمع الكتب، وصلنا إلى أكثر من مئتي كتاب ستُوزَّع على مكتبات المدارس.</p>',
        ],
        [
            'space' => 'social', 'author' => 's2', 'type' => 'discussion', 'hours' => 150, 'hidden' => true,
            'body' => '<p>اشترك الآن في الدورة المدفوعة واحصل على شهادة مضمونة، الأماكن محدودة جدًا!</p>',
        ],
        [
            'space' => 'volunteer', 'author' => 't0', 'type' => 'discussion', 'hours' => 460, 'pinned' => true,
            'body' => '<p>حملة تنظيف واحة بني يزقن يوم السبت القادم على الساعة الثامنة صباحًا. نلتقي أمام مدخل الجامعة، والقفازات والأكياس متوفرة.</p>',
        ],
        [
            'space' => 'volunteer', 'author' => 's13', 'type' => 'question', 'hours' => 380,
            'title' => 'هل تُحتسب ساعات التطوع ضمن الأنشطة الجامعية؟',
            'body' => '<p>سمعت أن بعض الكليات تمنح شهادة مشاركة، فهل يمكن إضافة ساعات التطوع إلى الملف الجامعي؟</p>',
        ],
        [
            'space' => 'volunteer', 'author' => 's12', 'type' => 'resource', 'hours' => 330,
            'title' => 'برنامج الأمم المتحدة للمتطوعين',
            'body' => '<p>فرص تطوع عن بُعد يمكن للطلبة المشاركة فيها.</p>',
            'link' => 'https://www.unv.org/',
        ],
        [
            'space' => 'volunteer', 'author' => 't0', 'type' => 'poll', 'hours' => 260, 'multiple' => true,
            'title' => 'ما الأيام التي تناسبكم للتطوع؟',
            'options' => ['الثلاثاء مساءً', 'الخميس مساءً', 'السبت صباحًا'],
            'closes_in_days' => -2,
        ],
        [
            'space' => 'volunteer', 'author' => 'student', 'type' => 'discussion', 'hours' => 120, 'report' => 's14',
            'body' => '<p>هل هناك من يرافقني لزيارة دار المسنين يوم الجمعة؟ نحتاج إلى أربعة متطوعين على الأقل.</p>',
        ],
        [
            'space' => 'environment', 'author' => 't1', 'type' => 'reflection', 'hours' => 420,
            'title' => 'الواحة مدرسة في الاقتصاد في الماء',
            'body' => '<p>نظام الفقارات وتقسيم الماء في واحات وادي ميزاب درس حيّ في الإدارة الجماعية للموارد. أدعو الطلبة إلى زيارة ميدانية لفهمه قبل أن نقترح حلولًا حديثة.</p>',
        ],
        [
            'space' => 'environment', 'author' => 's22', 'type' => 'discussion', 'hours' => 240,
            'body' => '<p>هل يمكن تركيب ألواح شمسية صغيرة في الإقامة الجامعية؟ أبحث عن زملاء لإعداد دراسة أولية.</p>',
        ],
        [
            'space' => 'research', 'author' => 'teacher', 'type' => 'discussion', 'hours' => 220,
            'body' => '<p>أرفقت في الاجتماع الماضي استبيان الأثر. أرجو أن يراجعه كل عضو قبل الأحد لنبدأ التوزيع.</p>',
        ],
        [
            'space' => 'club_environment', 'author' => 's32', 'type' => 'discussion', 'hours' => 180,
            'body' => '<p>اجتماع مكتب النادي يوم الإثنين في قاعة النشاطات. على جدول الأعمال: حملة التشجير وميزانية الفصل.</p>',
        ],
        [
            'space' => 'club_environment', 'author' => 'student', 'type' => 'question', 'hours' => 90,
            'title' => 'ما النباتات الأنسب لتشجير ساحة الكلية؟',
            'body' => '<p>نريد نباتات تتحمّل الحرارة وتستهلك قليلًا من الماء. هل من اقتراحات؟</p>',
        ],
        [
            'space' => 'club_media', 'author' => 's3', 'type' => 'resource', 'hours' => 60,
            'title' => 'مدخل إلى الصحافة',
            'body' => '<p>قراءة أولى قبل ورشة كتابة الخبر الأسبوع القادم.</p>',
            'link' => 'https://ar.wikipedia.org/wiki/%D8%B5%D8%AD%D8%A7%D9%81%D8%A9',
        ],
    ];

    /**
     * @var list<string>
     */
    public const array COMMENTS = [
        'فكرة ممتازة، أنا معكم.',
        'أقترح أن نوثّق النشاط بالصور بعد أخذ إذن المشاركين.',
        'شاركت في تجربة مشابهة العام الماضي، وكانت النتيجة مشجّعة.',
        'يمكن أن نستعين بنادي الإعلام لتغطية الحدث.',
        'هل هناك موعد محدّد؟ أريد أن أنظّم وقتي.',
        'شكرًا على المبادرة، هذا ما نحتاج إليه فعلًا.',
        'أرى أن نبدأ بمجموعة صغيرة ثم نوسّع المشاركة.',
        'ملاحظة مهمة، سأشاركها مع زملائي في القسم.',
        'أستطيع المساعدة في التنسيق مع إدارة الكلية.',
        'هل يمكن أن نجعلها نشاطًا شهريًا ثابتًا؟',
        'جميل! نحتاج فقط إلى تحديد المسؤوليات بوضوح.',
        'أتفق معك، والأهم هو الاستمرارية.',
    ];

    /**
     * @var list<string>
     */
    public const array REPLIES = [
        'شكرًا على الاقتراح، سنأخذه بعين الاعتبار.',
        'بالتأكيد، سأرسل التفاصيل قريبًا.',
        'نعم، وهذا ما نسعى إليه.',
    ];

    public const string BEST_ANSWER = '<p>ابدؤوا بمؤشرات بسيطة: عدد المستفيدين، ونسبة من عادوا للمشاركة، واستبيان قصير قبل النشاط وبعده. المهم أن تقيسوا الشيء نفسه في كل مرة.</p>';

    private CarbonImmutable $now;

    /** @var array<string, User> */
    private array $people = [];

    /** @var array<string, Space> */
    private array $spaces = [];

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoCommunitySeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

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
            $this->command?->info(sprintf('Seeded %d demo community spaces and %d posts.', count(self::SPACES), count(self::POSTS)));
        }
    }

    protected function seed(): bool
    {
        $institutionId = Institution::primaryId();

        if (Space::withoutGlobalScopes()->where('institution_id', $institutionId)->where('name', self::MARKER_SPACE)->exists()) {
            $this->command?->info('The demo community already exists: skipping DemoCommunitySeeder.');

            return false;
        }

        if (! $this->loadPeople($institutionId)) {
            $this->command?->warn('DemoCommunitySeeder skipped: run DemoUserSeeder first (demo teachers and students are missing).');

            return false;
        }

        $this->now = CarbonImmutable::now()->startOfHour();

        foreach (self::SPACES as $key => $spec) {
            $this->spaces[$key] = $this->seedSpace($institutionId, $spec);
        }

        foreach (self::POSTS as $index => $spec) {
            $this->seedPost($index, $spec);
        }

        return true;
    }

    protected function loadPeople(int $institutionId): bool
    {
        $named = User::query()->whereIn('email', DemoUserSeeder::NAMED_ACCOUNTS)->get()->keyBy('email');
        $teacher = $named->get(DemoUserSeeder::NAMED_ACCOUNTS['teacher']);
        $student = $named->get(DemoUserSeeder::NAMED_ACCOUNTS['student']);

        $others = fn (Role $role, int $count) => User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role($role->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->orderBy('id')
            ->limit($count)
            ->get()
            ->values();

        $teachers = $others(Role::Teacher, 4);
        $students = $others(Role::Student, 40);

        if (! $teacher instanceof User || ! $student instanceof User || $teachers->count() < 4 || $students->count() < 40) {
            return false;
        }

        $this->people = ['teacher' => $teacher, 'student' => $student];

        foreach ($teachers as $index => $user) {
            $this->people['t'.$index] = $user;
        }

        foreach ($students as $index => $user) {
            $this->people['s'.$index] = $user;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    protected function seedSpace(int $institutionId, array $spec): Space
    {
        $createdAt = $this->now->subDays((int) $spec['days']);
        $owner = $this->person((string) $spec['owner']);

        $space = new Space;
        $space->forceFill([
            'institution_id' => $institutionId,
            'kind' => SpaceKind::from((string) $spec['kind']),
            'access' => SpaceAccess::from((string) $spec['access']),
            'name' => $spec['name'],
            'description' => $spec['description'],
            'rules' => $spec['rules'],
            'created_by' => $owner->getKey(),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        $offices = array_flip((array) ($spec['officers'] ?? []));
        $rows = [[(string) $spec['owner'], SpaceRole::Owner, SpaceMemberStatus::Active]];

        foreach ((array) $spec['moderators'] as $key) {
            $rows[] = [(string) $key, SpaceRole::Moderator, SpaceMemberStatus::Active];
        }

        foreach ((array) $spec['members'] as $key) {
            $rows[] = [(string) $key, SpaceRole::Member, SpaceMemberStatus::Active];
        }

        foreach ((array) ($spec['pending'] ?? []) as $key) {
            $rows[] = [(string) $key, SpaceRole::Member, SpaceMemberStatus::Pending];
        }

        foreach ((array) ($spec['invited'] ?? []) as $key) {
            $rows[] = [(string) $key, SpaceRole::Member, SpaceMemberStatus::Invited];
        }

        if (isset($spec['student'])) {
            $rows[] = ['student', SpaceRole::Member, SpaceMemberStatus::from((string) $spec['student'])];
        }

        foreach ($rows as $position => [$key, $role, $status]) {
            $joinedAt = $createdAt->addHours(6 * $position);

            (new SpaceMember)->forceFill([
                'space_id' => $space->getKey(),
                'user_id' => $this->person($key)->getKey(),
                'role' => $role,
                'status' => $status,
                'club_office' => isset($offices[$key]) ? ClubOffice::from((string) $offices[$key]) : null,
                'invited_by' => $status === SpaceMemberStatus::Invited ? $owner->getKey() : null,
                'joined_at' => $status === SpaceMemberStatus::Active ? $joinedAt : null,
                'created_at' => $joinedAt,
                'updated_at' => $joinedAt,
            ])->save();
        }

        return $space;
    }

    /**
     * @param  array<string, mixed>  $spec
     */
    protected function seedPost(int $index, array $spec): void
    {
        $space = $this->spaces[(string) $spec['space']];
        $author = $this->person((string) $spec['author']);
        $createdAt = $this->now->subHours((int) $spec['hours']);
        $type = PostType::from((string) $spec['type']);
        $hidden = (bool) ($spec['hidden'] ?? false);

        $post = new Post;
        $post->forceFill([
            'space_id' => $space->getKey(),
            'user_id' => $author->getKey(),
            'type' => $type,
            'title' => $spec['title'] ?? null,
            'body' => $spec['body'] ?? null,
            'link_url' => $spec['link'] ?? null,
            'poll_allows_multiple' => (bool) ($spec['multiple'] ?? false),
            'poll_closes_at' => isset($spec['closes_in_days']) ? $this->now->addDays((int) $spec['closes_in_days']) : null,
            'pinned_at' => ($spec['pinned'] ?? false) ? $createdAt->addHour() : null,
            'hidden_at' => $hidden ? $createdAt->addHours(5) : null,
            'hidden_by' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ])->save();

        $readers = $this->activeMembers($space)->reject(fn (User $user): bool => $user->is($author))->values();

        if ($type === PostType::Poll) {
            $this->seedPoll($post, (array) ($spec['options'] ?? []), $readers->all());
        }

        if ($hidden) {
            foreach ([ReportReason::Spam, ReportReason::Inappropriate, ReportReason::Other] as $position => $reason) {
                $this->report($post, $readers[$position], $reason, $createdAt->addHours(1 + $position));
            }

            return;
        }

        if (isset($spec['report'])) {
            $this->report($post, $this->person((string) $spec['report']), ReportReason::Misinformation, $createdAt->addHours(3));
        }

        $this->seedComments($index, $post, $author, $readers->all(), $createdAt);
        $this->seedReactions($index, $post, $readers->all(), $createdAt);

        if (in_array($index, [0, 3, 7], true)) {
            $post->bookmarkers()->attach($this->person('student')->getKey(), ['created_at' => $createdAt->addDay()]);
        }
    }

    /**
     * @param  list<string>  $labels
     * @param  list<User>  $voters
     */
    protected function seedPoll(Post $post, array $labels, array $voters): void
    {
        $options = [];

        foreach (array_values($labels) as $position => $label) {
            $options[] = PollOption::query()->create(['post_id' => $post->getKey(), 'label' => $label, 'position' => $position + 1]);
        }

        foreach (array_slice($voters, 0, 8) as $position => $voter) {
            $choices = $post->poll_allows_multiple
                ? [$options[$position % count($options)], $options[($position + 1) % count($options)]]
                : [$options[$position % count($options)]];

            foreach ($choices as $option) {
                $option->voters()->attach($voter->getKey(), ['post_id' => $post->getKey()]);
            }
        }
    }

    /**
     * One or two top-level comments, often with a reply by the post's author; the question of student@ gets
     * teacher@'s best answer.
     *
     * @param  list<User>  $readers
     */
    protected function seedComments(int $index, Post $post, User $author, array $readers, CarbonImmutable $createdAt): void
    {
        $count = count($readers);

        if ($count === 0) {
            return;
        }

        $first = null;

        if ($post->type === PostType::Question && $author->is($this->person('student')) && $post->space_id === $this->spaces['social']->getKey()) {
            $first = $this->comment($post, $this->person('teacher'), self::BEST_ANSWER, $createdAt->addHours(2), bestAnswer: true);
        }

        $tops = 1 + ($index % 2);

        for ($position = 0; $position < $tops; $position++) {
            $commenter = $readers[($index + $position * 3) % $count];
            $text = self::COMMENTS[($index + $position * 5) % count(self::COMMENTS)];
            $comment = $this->comment($post, $commenter, '<p>'.$text.'</p>', $createdAt->addHours(3 + $position * 4));
            $first ??= $comment;
        }

        if ($first !== null && $index % 3 !== 2 && ! $first->author?->is($author)) {
            $this->comment($post, $author, '<p>'.self::REPLIES[$index % count(self::REPLIES)].'</p>', $createdAt->addHours(12), parent: $first);
        }

        if ($first !== null && ! $first->author?->is($author)) {
            $this->react($first, $author, ReactionType::Like, $createdAt->addHours(13));
        }
    }

    /**
     * @param  list<User>  $readers
     */
    protected function seedReactions(int $index, Post $post, array $readers, CarbonImmutable $createdAt): void
    {
        $types = ReactionType::cases();

        foreach (array_slice($readers, 0, ($index % 5) + 2) as $position => $reader) {
            $this->react($post, $reader, $types[($index + $position) % count($types)], $createdAt->addHours(2 + $position));
        }
    }

    protected function comment(Post $post, User $author, string $body, CarbonImmutable $at, bool $bestAnswer = false, ?Comment $parent = null): Comment
    {
        $comment = new Comment;
        $comment->forceFill([
            'post_id' => $post->getKey(),
            'user_id' => $author->getKey(),
            'parent_id' => $parent?->getKey(),
            'body' => $body,
            'best_answer_at' => $bestAnswer ? $at->addDay() : null,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();

        return $comment->setRelation('author', $author);
    }

    protected function react(Post|Comment $target, User $user, ReactionType $type, CarbonImmutable $at): void
    {
        (new Reaction)->forceFill([
            'user_id' => $user->getKey(),
            'reactable_type' => $target->getMorphClass(),
            'reactable_id' => $target->getKey(),
            'type' => $type,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();
    }

    protected function report(Post $post, User $reporter, ReportReason $reason, CarbonImmutable $at): void
    {
        $report = new ContentReport;
        $report->forceFill([
            'reportable_type' => $post->getMorphClass(),
            'reportable_id' => $post->getKey(),
            'user_id' => $reporter->getKey(),
            'reason' => $reason,
            'status' => ReportStatus::Open,
            'created_at' => $at,
            'updated_at' => $at,
        ])->save();
    }

    /**
     * Active members of the space, in membership order.
     *
     * @return Collection<int, User>
     */
    protected function activeMembers(Space $space): Collection
    {
        $ids = SpaceMember::query()
            ->where('space_id', $space->getKey())
            ->where('status', SpaceMemberStatus::Active->value)
            ->orderBy('id')
            ->pluck('user_id')
            ->all();

        $byId = collect($this->people)->keyBy(fn (User $user): int => (int) $user->getKey());

        return collect($ids)->map(fn (mixed $id): ?User => $byId->get((int) $id))->filter()->values();
    }

    protected function person(string $key): User
    {
        return $this->people[$key];
    }
}

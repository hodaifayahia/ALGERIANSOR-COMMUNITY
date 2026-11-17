<?php

namespace Database\Seeders;

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Institution;
use App\Models\Space;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Arabic demo announcements (Phases 5-6 contract §12; DemoUserSeeder::ENVIRONMENTS only): a national urgent
 * announcement asking for acknowledgement (by admin@), one for student@'s faculty (by the institution administrator),
 * one for teacher@'s demo space (when DemoCommunitySeeder ran), one scheduled and one expired; reads and
 * acknowledgements for student@ and the first demo students.
 *
 * Models only (no service, so no notifications: every published announcement is marked as already sent),
 * unrestricted, with the activity log off. Deterministic and idempotent: skips when the national announcement exists
 * or when the demo accounts are missing.
 */
class DemoAnnouncementSeeder extends Seeder
{
    public const string MARKER_TITLE = 'تعليمات السلامة خلال موجة الحر';

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoAnnouncementSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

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
            $this->command?->info('Seeded the demo announcements.');
        }
    }

    protected function seed(): bool
    {
        if (Announcement::withoutGlobalScopes()->where('title', self::MARKER_TITLE)->exists()) {
            $this->command?->info('The demo announcements already exist: skipping DemoAnnouncementSeeder.');

            return false;
        }

        $named = User::withoutGlobalScopes()->whereIn('email', DemoUserSeeder::NAMED_ACCOUNTS)->get()->keyBy('email');
        $admin = $named->get(DemoUserSeeder::NAMED_ACCOUNTS['admin']);
        $institutionAdmin = $named->get(DemoUserSeeder::NAMED_ACCOUNTS['institution_admin']);
        $teacher = $named->get(DemoUserSeeder::NAMED_ACCOUNTS['teacher']);
        $student = $named->get(DemoUserSeeder::NAMED_ACCOUNTS['student']);

        if (! $admin instanceof User || ! $institutionAdmin instanceof User || ! $teacher instanceof User || ! $student instanceof User) {
            $this->command?->warn('DemoAnnouncementSeeder skipped: run DemoUserSeeder first (the demo accounts are missing).');

            return false;
        }

        $institutionId = Institution::primaryId();
        $now = CarbonImmutable::now()->startOfHour();
        $student->loadMissing('profile');

        $national = $this->announcement([
            'institution_id' => null,
            'author_id' => $admin->id,
            'title' => self::MARKER_TITLE,
            'body' => '<p>نظرًا لارتفاع درجات الحرارة هذا الأسبوع، تُعدَّل مواعيد الأنشطة الميدانية لتُنظَّم قبل الساعة العاشرة صباحًا.</p><ul><li>احرصوا على شرب الماء بانتظام.</li><li>تجنّبوا التنقل وقت الظهيرة.</li><li>أبلغوا المشرفين عن أي عارض صحي.</li></ul>',
            'priority' => AnnouncementPriority::Urgent,
            'requires_acknowledgement' => true,
            'publish_at' => $now->subDays(2),
            'expires_at' => $now->addDays(12),
        ]);

        if ($student->profile?->faculty_id !== null) {
            $this->announcement([
                'institution_id' => $institutionId,
                'author_id' => $institutionAdmin->id,
                'title' => 'فتح التسجيل في أيام التوعية البيئية بالكلية',
                'body' => '<p>تدعو الكلية طلبتها إلى المشاركة في أيام التوعية البيئية. يتم التسجيل لدى رؤساء الأقسام إلى غاية نهاية الأسبوع المقبل.</p>',
                'priority' => AnnouncementPriority::Important,
                'audience' => AnnouncementAudience::Faculty,
                'faculty_id' => $student->profile->faculty_id,
                'publish_at' => $now->subDays(4),
            ]);
        }

        $space = Space::withoutGlobalScopes()
            ->where('institution_id', $institutionId)
            ->where('name', DemoCommunitySeeder::MARKER_SPACE)
            ->first();

        if ($space instanceof Space) {
            $this->announcement([
                'institution_id' => $institutionId,
                'author_id' => $teacher->id,
                'title' => 'اجتماع تنسيقي لأعضاء الفضاء',
                'body' => '<p>نلتقي يوم الأربعاء على الساعة الثانية زوالًا في قاعة الاجتماعات لتوزيع مهام حملة التشجير. حضوركم مهم.</p>',
                'audience' => AnnouncementAudience::Space,
                'space_id' => $space->id,
                'requires_acknowledgement' => true,
                'publish_at' => $now->subDay(),
            ]);
        }

        $this->announcement([
            'institution_id' => $institutionId,
            'author_id' => $institutionAdmin->id,
            'title' => 'برنامج الأسبوع الوطني للتطوع',
            'body' => '<p>يُنشر البرنامج المفصّل للأسبوع الوطني للتطوع مع مواعيد الورشات والأنشطة الميدانية.</p>',
            'publish_at' => $now->addDays(3),
            'notified_at' => null,
        ]);

        $this->announcement([
            'institution_id' => $institutionId,
            'author_id' => $institutionAdmin->id,
            'title' => 'غلق المكتبة المركزية للجرد السنوي',
            'body' => '<p>أُغلقت المكتبة المركزية ثلاثة أيام لإجراء الجرد السنوي، واستُؤنفت الإعارة بعدها.</p>',
            'publish_at' => $now->subDays(20),
            'expires_at' => $now->subDays(5),
        ]);

        $students = User::withoutGlobalScopes()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Student->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->orderBy('id')
            ->limit(6)
            ->get();

        $this->read($national, $student, $now->subDay(), acknowledged: true);

        foreach ($students->values() as $index => $member) {
            $this->read($national, $member, $now->subHours(30 - $index), acknowledged: $index < 4);
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function announcement(array $attributes): Announcement
    {
        return Announcement::query()->create([
            'priority' => AnnouncementPriority::Normal,
            'audience' => AnnouncementAudience::All,
            'requires_acknowledgement' => false,
            'notified_at' => $attributes['publish_at'] ?? null,
            ...$attributes,
        ]);
    }

    private function read(Announcement $announcement, User $user, CarbonImmutable $at, bool $acknowledged): void
    {
        AnnouncementRead::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $user->id,
            'read_at' => $at,
            'acknowledged_at' => $acknowledged ? $at->addMinutes(5) : null,
        ]);
    }
}

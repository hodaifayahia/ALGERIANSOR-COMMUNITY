<?php

namespace Database\Seeders;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Arabic demo events of the primary institution (Phases 5-6 contract §12; DemoUserSeeder::ENVIRONMENTS only), organised
 * by teacher@: a public on-site workshop (capacity 20, waiting list) where student@ holds a ticket, an online
 * conference, a full field action with two waitlisted students, and a past event with check-ins. Models only (no
 * notifications), unrestricted, activity log off, idempotent (skips when the first event exists) and deterministic
 * (the other demo students by id, fixed texts).
 */
class DemoEventSeeder extends Seeder
{
    public const string MARKER_TITLE = 'ورشة كتابة المشاريع التطوعية';

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoEventSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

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
            $this->command?->info('Seeded 4 demo events.');
        }
    }

    protected function seed(): bool
    {
        $institutionId = Institution::primaryId();

        if (Event::withoutGlobalScopes()->where('institution_id', $institutionId)->where('title', self::MARKER_TITLE)->exists()) {
            $this->command?->info('The demo events already exist: skipping DemoEventSeeder.');

            return false;
        }

        $teacher = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['teacher'])->first();
        $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->first();
        $students = User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Student->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->orderBy('id')
            ->limit(16)
            ->get()
            ->values();

        if (! $teacher instanceof User || ! $student instanceof User || $students->count() < 16) {
            $this->command?->warn('DemoEventSeeder skipped: run DemoUserSeeder first (demo teacher and students are missing).');

            return false;
        }

        $today = CarbonImmutable::now()->startOfDay();
        $event = fn (array $attributes): Event => Event::query()->create([
            'institution_id' => $institutionId,
            'organizer_id' => $teacher->getKey(),
            'waitlist_enabled' => true,
            'status' => EventStatus::Published,
            ...$attributes,
        ]);

        $workshop = $event([
            'title' => self::MARKER_TITLE,
            'description' => '<p>ورشة تطبيقية لتعلّم صياغة مشروع تطوعي من الفكرة إلى الميزانية، مع أمثلة من مبادرات الجامعة.</p>',
            'type' => EventType::Workshop,
            'format' => EventFormat::OnSite,
            'location' => 'قاعة المحاضرات الكبرى، جامعة غرداية',
            'starts_at' => $today->addDays(10)->setTime(9, 30),
            'ends_at' => $today->addDays(10)->setTime(12, 30),
            'registration_deadline' => $today->addDays(9)->setTime(23, 0),
            'capacity' => 20,
            'is_public' => true,
        ]);
        $this->register($workshop, collect([$student])->merge($students->slice(0, 5)), RegistrationStatus::Registered);

        $conference = $event([
            'title' => 'ندوة عن بُعد: التنمية المستدامة في واحات وادي ميزاب',
            'description' => '<p>لقاء مع باحثين حول حماية الواحات وترشيد استهلاك المياه، مفتوح لجميع الطلبة والأساتذة.</p>',
            'type' => EventType::Conference,
            'format' => EventFormat::Online,
            'online_url' => 'https://meet.example.org/asr-oasis',
            'starts_at' => $today->addDays(4)->setTime(14, 0),
            'ends_at' => $today->addDays(4)->setTime(16, 0),
            'is_public' => true,
        ]);
        $this->register($conference, $students->slice(5, 3), RegistrationStatus::Registered);

        $fieldAction = $event([
            'title' => 'حملة تنظيف ضفاف وادي ميزاب',
            'description' => '<p>نلتقي أمام المكتبة المركزية ومعنا القفازات والأكياس، ثم ننتقل معًا إلى ضفاف الوادي.</p>',
            'type' => EventType::FieldAction,
            'format' => EventFormat::OnSite,
            'location' => 'ساحة المكتبة المركزية، جامعة غرداية',
            'starts_at' => $today->addDays(7)->setTime(8, 0),
            'ends_at' => $today->addDays(7)->setTime(12, 0),
            'capacity' => 6,
        ]);
        $this->register($fieldAction, $students->slice(8, 6), RegistrationStatus::Registered);
        $this->register($fieldAction, $students->slice(14, 2), RegistrationStatus::Waitlisted);

        $past = $event([
            'title' => 'لقاء تعريفي بنادي المسؤولية الاجتماعية',
            'description' => '<p>تعرّف الطلبة الجدد على النادي وأنشطته ومشاريعه لهذه السنة الجامعية.</p>',
            'type' => EventType::Other,
            'format' => EventFormat::OnSite,
            'location' => 'المدرج 3، كلية العلوم الاجتماعية والإنسانية',
            'starts_at' => $today->subDays(12)->setTime(10, 0),
            'ends_at' => $today->subDays(12)->setTime(11, 30),
            'reminder_sent_at' => $today->subDays(13)->setTime(10, 0),
        ]);
        $this->register($past, collect([$student])->merge($students->slice(0, 7)), RegistrationStatus::Registered, $teacher);

        return true;
    }

    /**
     * Registers the members in order (one minute apart); with a checker, every other one is checked in.
     *
     * @param  iterable<int, User>  $members
     */
    protected function register(Event $event, iterable $members, RegistrationStatus $status, ?User $checker = null): void
    {
        $at = CarbonImmutable::instance($event->starts_at)->subDays(5);
        $index = 0;

        foreach ($members as $member) {
            $registration = EventRegistration::query()->create([
                'event_id' => $event->getKey(),
                'user_id' => $member->getKey(),
                'status' => $status,
                'checked_in_at' => $checker !== null && $index % 2 === 0 ? $event->starts_at->copy()->addMinutes(5 + $index) : null,
                'checked_in_by' => $checker !== null && $index % 2 === 0 ? $checker->getKey() : null,
            ]);
            $registration->forceFill(['created_at' => $at->addMinutes($index), 'updated_at' => $at->addMinutes($index)])->save();
            $index++;
        }
    }
}

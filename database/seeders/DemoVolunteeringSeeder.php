<?php

namespace Database\Seeders;

use App\Enums\HoursStatus;
use App\Enums\InitiativeStatus;
use App\Enums\Role;
use App\Enums\VolunteerStatus;
use App\Models\Cause;
use App\Models\Initiative;
use App\Models\InitiativeSession;
use App\Models\InitiativeVolunteer;
use App\Models\Institution;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Arabic demo data (Phases 5-6 contract §12; DemoUserSeeder::ENVIRONMENTS only): three initiatives supervised by
 * teacher@ and linked to causes, with sessions, volunteers and hours (approved / pending / rejected); student@ has
 * approved hours. Models only, no notifications, unrestricted, activity log off, idempotent (skipped when the first
 * initiative exists) and deterministic (dates relative to today).
 */
class DemoVolunteeringSeeder extends Seeder
{
    /**
     * title => [status, starts (days from today), ends, slots, cause slugs, location, description, sessions [title, day, hour, length]].
     *
     * @var array<string, array{status: InitiativeStatus, starts: int, ends: int, slots: int|null, causes: list<string>, location: string, description: string, sessions: list<array{0: string, 1: int, 2: int, 3: int}>}>
     */
    public const array INITIATIVES = [
        'تنظيف واحة غرداية' => [
            'status' => InitiativeStatus::Open,
            'starts' => -20,
            'ends' => 40,
            'slots' => 25,
            'causes' => ['oasis-palm-grove-preservation', 'sdg-15'],
            'location' => 'واحة بني يزقن، غرداية',
            'description' => '<p>حملة تطوعية لتنظيف الواحة وجمع النفايات وغرس فسائل النخيل بالتعاون مع جمعيات الحي.</p>',
            'sessions' => [['جمع النفايات', -10, 8, 4], ['غرس الفسائل', -3, 8, 4], ['تنظيف السواقي', 5, 8, 3]],
        ],
        'دعم محو الأمية' => [
            'status' => InitiativeStatus::Open,
            'starts' => -60,
            'ends' => 60,
            'slots' => null,
            'causes' => ['sdg-4', 'twiza-social-solidarity'],
            'location' => 'دار الشباب، غرداية',
            'description' => '<p>دروس مسائية في القراءة والكتابة لفائدة الكبار، يقدّمها طلبة متطوعون مرتين في الأسبوع.</p>',
            'sessions' => [['درس القراءة', -7, 17, 2], ['درس الكتابة', 2, 17, 2], ['درس الحساب', 9, 17, 2]],
        ],
        'حملة تشجير الحرم الجامعي' => [
            'status' => InitiativeStatus::Closed,
            'starts' => -30,
            'ends' => -2,
            'slots' => 15,
            'causes' => ['sdg-13', 'desertification-sand-encroachment'],
            'location' => 'الحرم الجامعي، جامعة غرداية',
            'description' => '<p>غرس الأشجار المقاومة للجفاف وسقيها داخل الحرم الجامعي للحدّ من زحف الرمال.</p>',
            'sessions' => [['يوم الغرس', -25, 9, 5], ['السقي الأسبوعي', -12, 9, 3]],
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoVolunteeringSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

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
            $this->command?->info(sprintf('Seeded %d demo volunteering initiatives.', count(self::INITIATIVES)));
        }
    }

    protected function seed(): bool
    {
        $institutionId = Institution::primaryId();

        if (Initiative::withoutGlobalScopes()->where('institution_id', $institutionId)->where('title', array_key_first(self::INITIATIVES))->exists()) {
            $this->command?->info('The demo initiatives already exist: skipping DemoVolunteeringSeeder.');

            return false;
        }

        $teacher = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['teacher'])->first();
        $student = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['student'])->first();
        $others = User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Student->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->orderBy('id')
            ->limit(6)
            ->get()
            ->values();

        if (! $teacher instanceof User || ! $student instanceof User || $others->count() < 6) {
            $this->command?->warn('DemoVolunteeringSeeder skipped: run DemoUserSeeder first (demo teacher and students are missing).');

            return false;
        }

        $today = CarbonImmutable::today();
        $index = 0;

        foreach (self::INITIATIVES as $title => $spec) {
            $initiative = Initiative::withoutGlobalScopes()->create([
                'institution_id' => $institutionId,
                'supervisor_id' => $teacher->id,
                'title' => $title,
                'description' => $spec['description'],
                'location' => $spec['location'],
                'starts_on' => $today->addDays($spec['starts'])->toDateString(),
                'ends_on' => $today->addDays($spec['ends'])->toDateString(),
                'slots' => $spec['slots'],
                'status' => $spec['status'],
            ]);

            $initiative->causes()->sync(
                Cause::withoutGlobalScopes()->whereIn('slug', $spec['causes'])->pluck('id')->all(),
            );

            $sessions = [];

            foreach ($spec['sessions'] as [$sessionTitle, $day, $hour, $length]) {
                $startsAt = $today->addDays($day)->setTime($hour, 0);
                $sessions[] = InitiativeSession::query()->create([
                    'initiative_id' => $initiative->id,
                    'title' => $sessionTitle,
                    'starts_at' => $startsAt,
                    'ends_at' => $startsAt->addHours($length),
                    'location' => $spec['location'],
                ]);
            }

            $volunteers = [$student, ...$others->slice($index * 2, 3)->all()];

            foreach ($volunteers as $position => $volunteer) {
                InitiativeVolunteer::query()->create([
                    'initiative_id' => $initiative->id,
                    'user_id' => $volunteer->id,
                    'status' => $position === 3 ? VolunteerStatus::Withdrawn : VolunteerStatus::Active,
                    'joined_at' => $today->addDays($spec['starts'] + 1 + $position)->setTime(10, 0),
                ]);
            }

            $this->seedHours($initiative, $sessions, $volunteers, $teacher, $index);
            $index++;
        }

        return true;
    }

    /**
     * Hours of past sessions: student@ gets approved hours on the first two initiatives, pending on the third and a
     * rejected entry on the second; the other volunteers a mix.
     *
     * @param  list<InitiativeSession>  $sessions
     * @param  list<User>  $volunteers
     */
    protected function seedHours(Initiative $initiative, array $sessions, array $volunteers, User $teacher, int $index): void
    {
        $past = array_values(array_filter($sessions, fn (InitiativeSession $session): bool => $session->ends_at->isPast()));
        $statuses = [
            0 => [HoursStatus::Approved, HoursStatus::Approved, HoursStatus::Pending],
            1 => [HoursStatus::Approved, HoursStatus::Rejected, HoursStatus::Pending],
            2 => [HoursStatus::Pending, HoursStatus::Approved, HoursStatus::Approved],
        ][$index] ?? [HoursStatus::Pending];

        foreach ($past as $sessionIndex => $session) {
            foreach (array_slice($volunteers, 0, 3) as $position => $volunteer) {
                $status = $statuses[($sessionIndex + $position) % count($statuses)];
                $reviewed = $status !== HoursStatus::Pending;

                VolunteerHour::withoutGlobalScopes()->create([
                    'institution_id' => $initiative->institution_id,
                    'initiative_id' => $initiative->id,
                    'user_id' => $volunteer->id,
                    'initiative_session_id' => $session->id,
                    'worked_on' => $session->starts_at->toDateString(),
                    'hours' => number_format((float) ($session->starts_at->diffInMinutes($session->ends_at) / 60) - ($position * 0.5), 2, '.', ''),
                    'description' => 'المشاركة في «'.$session->title.'» ضمن مبادرة «'.$initiative->title.'».',
                    'status' => $status,
                    'reviewed_by' => $reviewed ? $teacher->id : null,
                    'reviewed_at' => $reviewed ? $session->ends_at->addDay() : null,
                    'review_note' => $status === HoursStatus::Rejected ? 'عدد الساعات أكبر من مدة الحصة، يُرجى التصحيح وإعادة التسجيل.' : null,
                ]);
            }
        }
    }
}

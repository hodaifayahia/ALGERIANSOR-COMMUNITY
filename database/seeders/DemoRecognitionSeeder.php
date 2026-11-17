<?php

namespace Database\Seeders;

use App\Enums\HoursStatus;
use App\Enums\PointSource;
use App\Enums\ProjectStatus;
use App\Enums\Role;
use App\Models\Comment;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\PointEntry;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Settings\FeatureSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\BadgeAwarder;
use App\Support\Recognition\PointsLedger;
use Illuminate\Database\Seeder;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Demo points ledger and badges (Phase 8 contract §12; DemoUserSeeder::ENVIRONMENTS only): replays the existing demo
 * data (check-ins, approved hours, accepted projects, best answers) through PointsLedger with `gamification` on, adds
 * three manual adjustments by admin@, then evaluates the badges of every student without notifications. Unrestricted,
 * activity log off, idempotent (the ledger is; adjustments are keyed by their reason).
 */
class DemoRecognitionSeeder extends Seeder
{
    /**
     * Named account key => [points, reason].
     *
     * @var array<string, array{0: int, 1: string}>
     */
    public const array ADJUSTMENTS = [
        'student' => [40, 'تنظيم حملة التبرع بالدم في الحي الجامعي'],
        'media' => [25, 'تغطية إعلامية متميزة لأسبوع المسؤولية الاجتماعية'],
        'new_student' => [10, 'المساهمة في استقبال الطلبة الجدد'],
    ];

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoRecognitionSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        $features = app(FeatureSettings::class);
        $wasOn = (bool) $features->gamification;
        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        if (! $wasOn) {
            $features->gamification = true;
            $features->save();
        }

        try {
            $entries = CurrentInstitution::instance()->runUnrestricted(fn (): int => $this->seed());
        } finally {
            if (! $wasOn) {
                $features->gamification = false;
                $features->save();
            }

            if ($wasLogging) {
                $activityLog->enable();
            }
        }

        $this->command?->info(sprintf('Demo points ledger: %d entries.', $entries));
    }

    protected function seed(): int
    {
        $ledger = app(PointsLedger::class);
        $users = fn (iterable $ids) => User::withoutInstitutionScope()->whereKey(collect($ids)->unique()->values()->all())->get()->keyBy('id');

        $registrations = EventRegistration::query()->whereNotNull('checked_in_at')->get();
        $events = Event::query()->whereKey($registrations->pluck('event_id')->unique())->get()->keyBy('id');
        $members = $users($registrations->pluck('user_id'));

        foreach ($registrations as $registration) {
            $member = $members->get($registration->user_id);
            $event = $events->get($registration->event_id);

            if ($member instanceof User && $event instanceof Event) {
                $ledger->award($member, PointSource::EventAttended, $event);
            }
        }

        $hours = VolunteerHour::query()->where('status', HoursStatus::Approved->value)->get();
        $members = $users($hours->pluck('user_id'));

        foreach ($hours as $hour) {
            $member = $members->get($hour->user_id);

            if ($member instanceof User) {
                $ledger->award($member, PointSource::VolunteerHours, $hour, (float) $hour->hours);
            }
        }

        $projects = Project::query()
            ->whereIn('status', array_map(fn (ProjectStatus $status): string => $status->value, ProjectStatus::showcasedCases()))
            ->get()
            ->keyBy('id');
        $teams = ProjectMember::query()
            ->whereIn('project_id', $projects->keys())
            ->get()
            ->map(fn (ProjectMember $membership): array => [(int) $membership->project_id, (int) $membership->user_id])
            ->merge($projects->filter(fn (Project $project): bool => $project->lead_id !== null)
                ->map(fn (Project $project): array => [(int) $project->getKey(), (int) $project->lead_id])
                ->values());
        $members = $users($teams->pluck(1));

        foreach ($teams as [$projectId, $userId]) {
            $member = $members->get($userId);
            $project = $projects->get($projectId);

            if ($member instanceof User && $project instanceof Project) {
                $ledger->award($member, PointSource::ProjectAccepted, $project);
            }
        }

        $answers = Comment::query()->whereNotNull('best_answer_at')->get();
        $members = $users($answers->pluck('user_id'));

        foreach ($answers as $answer) {
            $member = $members->get($answer->user_id);

            if ($member instanceof User) {
                $ledger->award($member, PointSource::BestAnswer, $answer);
            }
        }

        $admin = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['admin'])->first();

        if ($admin instanceof User) {
            foreach (self::ADJUSTMENTS as $account => [$points, $reason]) {
                $member = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS[$account])->first();

                if ($member instanceof User && ! PointEntry::query()
                    ->where('user_id', $member->getKey())
                    ->where('source', PointSource::Manual->value)
                    ->where('reason', $reason)
                    ->exists()) {
                    $ledger->adjust($admin, $member, $points, $reason);
                }
            }
        }

        $awarder = app(BadgeAwarder::class);

        User::withoutInstitutionScope()
            ->role(Role::Student->value)
            ->whereIn('id', PointEntry::query()->select('user_id'))
            ->get()
            ->each(fn (User $student): array => $awarder->evaluate($student, notify: false));

        return PointEntry::query()->count();
    }
}

<?php

namespace Database\Seeders;

use App\Enums\CertificateType;
use App\Enums\HoursStatus;
use App\Enums\Locale;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\Institution;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Arabic demo certificates (Phase 8 contract §12; DemoUserSeeder::ENVIRONMENTS only): attendance certificates for the
 * checked-in attendees of the latest ended demo event, volunteering certificates (approved hours summed) for one
 * initiative, one manual «شهادة تقدير لعضوية خلية الإعلام» for media@, and one revoked certificate. Models only (no
 * notifications), unrestricted, activity log off, idempotent (skipped once the manual certificate exists).
 */
class DemoCertificateSeeder extends Seeder
{
    public const string MANUAL_TITLE = 'شهادة تقدير لعضوية خلية الإعلام';

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoCertificateSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            $count = CurrentInstitution::instance()->runUnrestricted(fn (): int => DB::transaction(fn (): int => $this->seed()));
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }

        if ($count > 0) {
            $this->command?->info(sprintf('Seeded %d demo certificates.', $count));
        }
    }

    protected function seed(): int
    {
        $institutionId = Institution::primaryId();
        $admin = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['institution_admin'])->first();
        $media = User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['media'])->first();

        if ($admin === null || $media === null) {
            $this->command?->warn('DemoCertificateSeeder skipped: run DemoUserSeeder first.');

            return 0;
        }

        if (Certificate::withoutGlobalScopes()->where('type', CertificateType::Manual->value)->where('user_id', $media->getKey())->exists()) {
            $this->command?->info('The demo certificates already exist: skipping DemoCertificateSeeder.');

            return 0;
        }

        $issued = [];

        $event = Event::query()
            ->where('institution_id', $institutionId)
            ->where('ends_at', '<=', now())
            ->whereHas('registrations', fn ($registrations) => $registrations->whereNotNull('checked_in_at'))
            ->latest('ends_at')
            ->first();

        if ($event !== null) {
            $attendees = EventRegistration::query()
                ->where('event_id', $event->getKey())
                ->whereNotNull('checked_in_at')
                ->orderBy('id')
                ->pluck('user_id');

            foreach ($this->members($attendees->all(), $institutionId) as $user) {
                $issued[] = $this->issue($admin, $user, CertificateType::EventAttendance, $event, null);
            }
        }

        $initiative = Initiative::query()
            ->where('institution_id', $institutionId)
            ->whereHas('hours', fn ($hours) => $hours->where('status', HoursStatus::Approved->value))
            ->orderBy('id')
            ->first();

        if ($initiative !== null) {
            $hours = VolunteerHour::query()
                ->where('initiative_id', $initiative->getKey())
                ->where('status', HoursStatus::Approved->value)
                ->groupBy('user_id')
                ->selectRaw('user_id, SUM(hours) as total_hours')
                ->pluck('total_hours', 'user_id');

            foreach ($this->members(array_keys($hours->all()), $institutionId) as $user) {
                $total = number_format((float) $hours[$user->getKey()], 2, '.', '');
                $issued[] = $this->issue($admin, $user, CertificateType::VolunteerHours, $initiative, $total);
            }
        }

        $issued[] = Certificate::query()->create([
            'code' => Certificate::generateCode(),
            'institution_id' => $media->institution_id ?? $institutionId,
            'user_id' => $media->getKey(),
            'type' => CertificateType::Manual,
            'holder_name' => $this->holderName($media),
            'title' => [
                'ar' => self::MANUAL_TITLE,
                'fr' => 'Certificat de reconnaissance pour l’engagement à la cellule médias',
                'en' => 'Certificate of recognition for the media cell membership',
            ],
            'issued_at' => now()->subDays(10),
            'issued_by' => $admin->getKey(),
        ]);

        $first = $issued[0];

        if (count($issued) > 2) {
            $first->forceFill([
                'revoked_at' => now()->subDay(),
                'revoked_by' => $admin->getKey(),
                'revocation_reason' => 'صدرت عن طريق الخطأ: لم يحضر العضو الورشة كاملة.',
            ])->save();
        }

        return count($issued);
    }

    /**
     * Active members of the institution among the given ids, in id order.
     *
     * @param  array<int, mixed>  $ids
     * @return iterable<User>
     */
    private function members(array $ids, int $institutionId): iterable
    {
        return User::query()
            ->whereKey($ids)
            ->where('institution_id', $institutionId)
            ->active()
            ->orderBy('id')
            ->get();
    }

    private function issue(User $issuer, User $holder, CertificateType $type, Model $subject, ?string $hours): Certificate
    {
        $title = [];

        foreach (Locale::cases() as $locale) {
            $title[$locale->value] = (string) __('certificates.titles.'.$type->value, ['subject' => (string) $subject->getAttribute('title')], $locale->value);
        }

        return Certificate::query()->create([
            'code' => Certificate::generateCode(),
            'institution_id' => $holder->institution_id,
            'user_id' => $holder->getKey(),
            'type' => $type,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'holder_name' => $this->holderName($holder),
            'title' => $title,
            'hours' => $hours,
            'issued_at' => now()->subDays(3),
            'issued_by' => $issuer->getKey(),
        ]);
    }

    private function holderName(User $user): string
    {
        $arabic = trim((string) $user->name_ar);

        return mb_substr($arabic !== '' ? $arabic : (string) $user->name, 0, 160);
    }
}

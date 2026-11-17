<?php

namespace App\Support\Certificates;

use App\Enums\CertificateType;
use App\Enums\HoursStatus;
use App\Enums\Locale;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Notifications\Certificates\CertificateIssued;
use App\Support\Recognition\RecognitionException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Issues and revokes certificates (Phase 8 contract §6, ADR P8-K). Bulk issuance per subject: checked-in attendees of
 * an event, volunteers with approved hours of an initiative (the sum is printed), the team of a showcased project.
 * Only active members of the subject's institution are eligible (a certificate lives in its holder's institution);
 * issuance is idempotent (one non-revoked certificate per holder, type and subject), and each new certificate notifies
 * its holder after commit. Holder name and title are snapshotted in ar/fr/en.
 */
final class CertificateIssuer
{
    public const string EVENT_ISSUED_BULK = 'certificate_issued_bulk';

    public const string EVENT_REVOKED = 'certificate_revoked';

    /**
     * @return int issued count
     */
    public function issueForEvent(User $actor, Event $event): int
    {
        $this->authorizeSubject($actor, $event);

        /** Registrations of a subject the actor may manage (checked above), whatever the current institution. */
        $holderIds = EventRegistration::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->where('event_id', $event->getKey())
            ->whereNotNull('checked_in_at')
            ->pluck('user_id')
            ->all();

        return $this->issueBulk($actor, $event, CertificateType::EventAttendance, array_fill_keys($holderIds, null));
    }

    /**
     * @return int issued count
     */
    public function issueForInitiative(User $actor, Initiative $initiative): int
    {
        $this->authorizeSubject($actor, $initiative);

        /** Approved hours of a subject the actor may manage (checked above). */
        $hours = VolunteerHour::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->where('initiative_id', $initiative->getKey())
            ->where('status', HoursStatus::Approved->value)
            ->groupBy('user_id')
            ->selectRaw('user_id, SUM(hours) as total_hours')
            ->get()
            ->filter(fn (VolunteerHour $row): bool => (float) $row->getAttribute('total_hours') > 0)
            ->mapWithKeys(fn (VolunteerHour $row): array => [
                (int) $row->user_id => number_format((float) $row->getAttribute('total_hours'), 2, '.', ''),
            ])
            ->all();

        return $this->issueBulk($actor, $initiative, CertificateType::VolunteerHours, $hours);
    }

    /**
     * @return int issued count
     */
    public function issueForProject(User $actor, Project $project): int
    {
        $this->authorizeSubject($actor, $project);

        if (! $project->status->isShowcased()) {
            throw new RecognitionException((string) __('certificates.errors.project_not_showcased'));
        }

        $holderIds = ProjectMember::query()
            ->where('project_id', $project->getKey())
            ->pluck('user_id')
            ->all();

        return $this->issueBulk($actor, $project, CertificateType::ProjectAccepted, array_fill_keys($holderIds, null));
    }

    /**
     * @param  array<string, mixed>  $title  {ar, fr, en}, Arabic required
     */
    public function issueManual(User $actor, User $holder, array $title): Certificate
    {
        Gate::forUser($actor)->authorize('create', Certificate::class);

        $translations = [];

        foreach (Locale::cases() as $locale) {
            $value = trim((string) ($title[$locale->value] ?? ''));

            if ($value !== '') {
                $translations[$locale->value] = mb_substr($value, 0, 200);
            }
        }

        if (! isset($translations[Locale::Ar->value])) {
            throw new RecognitionException((string) __('certificates.errors.title_required'));
        }

        if (! $holder->isActive() || $holder->institution_id === null || ! $this->mayActOn($actor, $holder->institution_id)) {
            throw new RecognitionException((string) __('certificates.errors.not_eligible'));
        }

        $certificate = DB::transaction(fn (): Certificate => $this->create($actor, $holder, CertificateType::Manual, null, $translations, null));

        $holder->notify(new CertificateIssued($certificate));

        return $certificate;
    }

    public function revoke(User $actor, Certificate $certificate, string $reason): void
    {
        if ($certificate->isRevoked()) {
            throw new RecognitionException((string) __('certificates.errors.already_revoked'));
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw new RecognitionException((string) __('certificates.errors.reason_required'));
        }

        Gate::forUser($actor)->authorize('revoke', $certificate);

        DB::transaction(function () use ($actor, $certificate, $reason): void {
            $certificate->forceFill([
                'revoked_at' => now(),
                'revoked_by' => $actor->getKey(),
                'revocation_reason' => mb_substr($reason, 0, (int) config('asr.certificates.revocation_reason_max', 255)),
            ])->save();

            activity()
                ->performedOn($certificate)
                ->causedBy($actor)
                ->event(self::EVENT_REVOKED)
                ->withProperties(['reason' => $certificate->revocation_reason])
                ->log(self::EVENT_REVOKED);
        });
    }

    /**
     * @param  array<int, string|null>  $holders  user id => hours (volunteer certificates) or null
     */
    private function issueBulk(User $actor, Event|Initiative|Project $subject, CertificateType $type, array $holders): int
    {
        if ($holders === []) {
            return 0;
        }

        $institutionId = (int) $subject->getAttribute('institution_id');

        /** Holders are read across the scope, then limited to active members of the subject's institution. */
        $users = User::query()
            ->withoutGlobalScope(InstitutionScope::class)
            ->whereKey(array_keys($holders))
            ->where('institution_id', $institutionId)
            ->get()
            ->filter(fn (User $user): bool => $user->isActive());

        /** Existing non-revoked certificates of the same subject make issuance idempotent. */
        $already = Certificate::withoutInstitutionScope()
            ->where('type', $type->value)
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->whereNull('revoked_at')
            ->pluck('user_id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        $subjectTitle = (string) $subject->getAttribute('title');
        $title = [];

        foreach (Locale::cases() as $locale) {
            $title[$locale->value] = (string) __('certificates.titles.'.$type->value, ['subject' => $subjectTitle], $locale->value);
        }

        $issued = DB::transaction(function () use ($actor, $subject, $type, $holders, $users, $already, $title): array {
            $issued = [];

            foreach ($users as $user) {
                if (in_array((int) $user->getKey(), $already, true)) {
                    continue;
                }

                $issued[] = [$user, $this->create($actor, $user, $type, $subject, $title, $holders[(int) $user->getKey()] ?? null)];
            }

            if ($issued !== []) {
                activity()
                    ->performedOn($subject)
                    ->causedBy($actor)
                    ->event(self::EVENT_ISSUED_BULK)
                    ->withProperties(['type' => $type->value, 'count' => count($issued)])
                    ->log(self::EVENT_ISSUED_BULK);
            }

            return $issued;
        });

        foreach ($issued as [$user, $certificate]) {
            $user->notify(new CertificateIssued($certificate));
        }

        return count($issued);
    }

    /**
     * @param  array<string, string>  $title
     */
    private function create(User $actor, User $holder, CertificateType $type, ?Model $subject, array $title, ?string $hours): Certificate
    {
        $arabic = trim((string) $holder->name_ar);

        return Certificate::query()->create([
            'code' => Certificate::generateCode(),
            'institution_id' => $holder->institution_id,
            'user_id' => $holder->getKey(),
            'type' => $type,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'holder_name' => mb_substr($arabic !== '' ? $arabic : (string) $holder->name, 0, 160),
            'title' => $title,
            'hours' => $hours,
            'issued_at' => now(),
            'issued_by' => $actor->getKey(),
        ]);
    }

    private function authorizeSubject(User $actor, Event|Initiative|Project $subject): void
    {
        Gate::forUser($actor)->authorize('create', Certificate::class);

        if (! $this->mayActOn($actor, (int) $subject->getAttribute('institution_id'))) {
            throw new RecognitionException((string) __('certificates.errors.other_institution'));
        }
    }

    private function mayActOn(User $actor, int $institutionId): bool
    {
        return $actor->canAccessAllInstitutions() || $actor->institution_id === $institutionId;
    }
}

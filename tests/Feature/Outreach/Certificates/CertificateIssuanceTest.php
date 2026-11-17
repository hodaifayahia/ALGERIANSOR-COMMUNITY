<?php

use App\Enums\CertificateType;
use App\Enums\NotificationCategory;
use App\Enums\ProjectMemberRole;
use App\Enums\ProjectStatus;
use App\Models\Certificate;
use App\Models\EventRegistration;
use App\Models\ProjectMember;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Notifications\Certificates\CertificateIssued;
use App\Support\Certificates\CertificateIssuer;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\RecognitionException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Outreach\Support\OutreachWorld;

/*
 * Certificate issuance (Phase 8 contract §6, §9, §13 p8-talents, ADR P8-K): bulk per source (eligibility, idempotence,
 * hours sum, other institution refused), manual, revocation, and the CertificateIssued notification.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
    $this->issuer = app(CertificateIssuer::class);
    Notification::fake();
});

/**
 * Runs an issuer call the way the admin panel does: as the actor, in the actor's institution context.
 */
function asActor(User $actor, Closure $callback): mixed
{
    test()->actingAs($actor);
    CurrentInstitution::instance()->resolveFor($actor);

    return $callback();
}

/**
 * @return Collection<int, Certificate>
 */
function certificatesOf(User $user): Collection
{
    return Certificate::withoutInstitutionScope()->where('user_id', $user->getKey())->get();
}

it('issues attendance certificates to checked-in attendees once', function (): void {
    $w = $this->world;
    $absent = $w->outsider['a'];
    EventRegistration::factory()->create(['event_id' => $w->event['a']->getKey(), 'user_id' => $absent->getKey()]);

    $count = asActor($w->admin['a'], fn (): int => $this->issuer->issueForEvent($w->admin['a'], $w->event['a']));

    expect($count)->toBe(1)
        ->and(certificatesOf($absent))->toHaveCount(0);

    $certificate = certificatesOf($w->owner['a'])->sole();
    expect($certificate->type)->toBe(CertificateType::EventAttendance)
        ->and($certificate->subject_id)->toBe($w->event['a']->getKey())
        ->and($certificate->institution_id)->toBe($w->a->getKey())
        ->and($certificate->issued_by)->toBe($w->admin['a']->getKey())
        ->and($certificate->code)->toMatch('/^ASR-[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}$/')
        ->and($certificate->getTranslation('title', 'ar'))->toBe(__('certificates.titles.event_attendance', ['subject' => $w->event['a']->title], 'ar'))
        ->and($certificate->getTranslation('title', 'fr'))->toContain($w->event['a']->title)
        ->and($certificate->holder_name)->not->toBe('');

    expect(asActor($w->admin['a'], fn (): int => $this->issuer->issueForEvent($w->admin['a'], $w->event['a'])))->toBe(0)
        ->and(certificatesOf($w->owner['a']))->toHaveCount(1)
        ->and(DB::table('activity_log')->where('event', CertificateIssuer::EVENT_ISSUED_BULK)->count())->toBe(1);

    Notification::assertSentToTimes($w->owner['a'], CertificateIssued::class, 1);
});

it('issues again after a revocation, never twice while valid', function (): void {
    $w = $this->world;
    asActor($w->admin['a'], fn (): int => $this->issuer->issueForEvent($w->admin['a'], $w->event['a']));
    $first = certificatesOf($w->owner['a'])->sole();

    asActor($w->admin['a'], fn () => $this->issuer->revoke($w->admin['a'], $first, 'خطأ في الإصدار'));

    expect(asActor($w->admin['a'], fn (): int => $this->issuer->issueForEvent($w->admin['a'], $w->event['a'])))->toBe(1)
        ->and(certificatesOf($w->owner['a']))->toHaveCount(2);
});

it('issues volunteering certificates with the sum of approved hours', function (): void {
    $w = $this->world;
    $approved = (float) VolunteerHour::withoutGlobalScopes()->where('user_id', $w->owner['a']->getKey())->sum('hours');
    VolunteerHour::factory()->approved()->create([
        'institution_id' => $w->a->getKey(),
        'initiative_id' => $w->initiative['a']->getKey(),
        'user_id' => $w->owner['a']->getKey(),
        'hours' => 2.5,
        'reviewed_by' => $w->teacher['a']->getKey(),
    ]);
    VolunteerHour::factory()->create([
        'institution_id' => $w->a->getKey(),
        'initiative_id' => $w->initiative['a']->getKey(),
        'user_id' => $w->outsider['a']->getKey(),
        'hours' => 4,
    ]);

    $count = asActor($w->admin['a'], fn (): int => $this->issuer->issueForInitiative($w->admin['a'], $w->initiative['a']));

    expect($count)->toBe(1)
        ->and(certificatesOf($w->outsider['a']))->toHaveCount(0)
        ->and((float) certificatesOf($w->owner['a'])->sole()->hours)->toBe($approved + 2.5)
        ->and(certificatesOf($w->owner['a'])->sole()->type)->toBe(CertificateType::VolunteerHours);
});

it('issues project certificates to the team of a showcased project only', function (): void {
    $w = $this->world;
    ProjectMember::query()->create([
        'project_id' => $w->project['a']->getKey(),
        'user_id' => $w->publicStudent['a']->getKey(),
        'role' => ProjectMemberRole::Member,
        'joined_at' => now(),
    ]);

    expect(asActor($w->admin['a'], fn (): int => $this->issuer->issueForProject($w->admin['a'], $w->project['a'])))->toBe(2)
        ->and(certificatesOf($w->publicStudent['a'])->sole()->type)->toBe(CertificateType::ProjectAccepted);

    $w->project['b']->forceFill(['status' => ProjectStatus::UnderReview])->save();

    expect(fn () => asActor($w->national, fn (): int => $this->issuer->issueForProject($w->national, $w->project['b'])))
        ->toThrow(RecognitionException::class, __('certificates.errors.project_not_showcased'));
});

it('refuses other institutions and members without the permission', function (): void {
    $w = $this->world;

    expect(fn () => asActor($w->admin['a'], fn (): int => $this->issuer->issueForEvent($w->admin['a'], $w->event['b'])))
        ->toThrow(RecognitionException::class, __('certificates.errors.other_institution'));

    expect(fn () => asActor($w->teacher['a'], fn (): int => $this->issuer->issueForEvent($w->teacher['a'], $w->event['a'])))
        ->toThrow(AuthorizationException::class);

    expect(asActor($w->national, fn (): int => $this->issuer->issueForEvent($w->national, $w->event['b'])))->toBe(1)
        ->and(certificatesOf($w->owner['b'])->sole()->institution_id)->toBe($w->b->getKey());
});

it('issues a manual certificate with an Arabic title to a member of the institution', function (): void {
    $w = $this->world;

    $certificate = asActor($w->admin['a'], fn (): Certificate => $this->issuer->issueManual($w->admin['a'], $w->teacher['a'], [
        'ar' => 'شهادة تقدير للتأطير',
        'fr' => 'Certificat de reconnaissance',
        'en' => '',
    ]));

    expect($certificate->type)->toBe(CertificateType::Manual)
        ->and($certificate->subject_id)->toBeNull()
        ->and($certificate->getTranslations('title'))->toBe(['ar' => 'شهادة تقدير للتأطير', 'fr' => 'Certificat de reconnaissance']);

    expect(fn () => asActor($w->admin['a'], fn () => $this->issuer->issueManual($w->admin['a'], $w->teacher['a'], ['fr' => 'Sans arabe'])))
        ->toThrow(RecognitionException::class, __('certificates.errors.title_required'));

    expect(fn () => asActor($w->admin['a'], fn () => $this->issuer->issueManual($w->admin['a'], $w->teacher['b'], ['ar' => 'شهادة'])))
        ->toThrow(RecognitionException::class, __('certificates.errors.not_eligible'));
});

it('revokes with a reason, once, within the institution', function (): void {
    $w = $this->world;
    [$certificateA, $certificateB] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        Certificate::factory()->forUser($w->owner['a'])->create(),
        Certificate::factory()->forUser($w->owner['b'])->create(),
    ]);

    expect(fn () => asActor($w->admin['a'], fn () => $this->issuer->revoke($w->admin['a'], $certificateA, '  ')))
        ->toThrow(RecognitionException::class, __('certificates.errors.reason_required'));

    asActor($w->admin['a'], fn () => $this->issuer->revoke($w->admin['a'], $certificateA, 'صدرت عن طريق الخطأ'));

    expect($certificateA->refresh()->isRevoked())->toBeTrue()
        ->and($certificateA->revoked_by)->toBe($w->admin['a']->getKey())
        ->and($certificateA->revocation_reason)->toBe('صدرت عن طريق الخطأ')
        ->and(DB::table('activity_log')->where('event', CertificateIssuer::EVENT_REVOKED)->count())->toBe(1);

    expect(fn () => asActor($w->admin['a'], fn () => $this->issuer->revoke($w->admin['a'], $certificateA, 'مرة أخرى')))
        ->toThrow(RecognitionException::class, __('certificates.errors.already_revoked'));

    expect(fn () => asActor($w->admin['a'], fn () => $this->issuer->revoke($w->admin['a'], $certificateB, 'سبب')))
        ->toThrow(AuthorizationException::class);
});

it('notifies the holder in the recognition category and drops the notification once revoked', function (): void {
    $w = $this->world;
    asActor($w->admin['a'], fn (): int => $this->issuer->issueForEvent($w->admin['a'], $w->event['a']));
    $certificate = certificatesOf($w->owner['a'])->sole();

    Notification::assertSentTo($w->owner['a'], CertificateIssued::class, function (CertificateIssued $notification, array $channels) use ($w, $certificate): bool {
        $filament = $notification->toFilament($w->owner['a']);

        return $notification->certificate->is($certificate)
            && CertificateIssued::category() === NotificationCategory::Recognition
            && in_array('database', $channels, true)
            && $notification->shouldSend($w->owner['a'], 'database')
            && ! $notification->shouldSend($w->teacher['a'], 'database')
            && $filament->getViewData()['target_uuid'] === $certificate->uuid
            && str_contains((string) collect($filament->getActions())->first()?->getUrl(), '/student/certificates');
    });
    Notification::assertNotSentTo($w->outsider['a'], CertificateIssued::class);

    $certificate->forceFill(['revoked_at' => now()])->save();
    expect((new CertificateIssued($certificate))->shouldSend($w->owner['a'], 'database'))->toBeFalse();
});

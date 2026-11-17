<?php

use App\Enums\BadgeMetric;
use App\Enums\CertificateStatus;
use App\Enums\CertificateType;
use App\Enums\LeaderboardPeriod;
use App\Enums\NewsCategory;
use App\Enums\NewsletterIssueStatus;
use App\Enums\NotificationCategory;
use App\Enums\PointSource;
use App\Enums\TalentCategory;
use App\Enums\TalentVisibility;
use App\Models\Agreement;
use App\Models\Badge;
use App\Models\Certificate;
use App\Models\Event;
use App\Models\Initiative;
use App\Models\NewsletterIssue;
use App\Models\NewsPost;
use App\Models\PointEntry;
use App\Models\Project;
use App\Models\TalentProfile;
use App\Models\User;
use App\Models\UserBadge;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Recognition\CertificateCode;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Outreach\Support\OutreachWorld;

/*
 * Phase 8 foundation (contract §2-§4, §6 core): schema, enums, models and scopes, certificate codes.
 */

it('creates the outreach tables with their columns', function (): void {
    expect(Schema::hasColumns('talent_profiles', ['uuid', 'institution_id', 'user_id', 'headline', 'bio', 'categories', 'skills', 'links', 'is_open_to_opportunities', 'visibility', 'public_consent_at', 'hidden_at', 'hidden_by', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('agreements', ['uuid', 'organization_id', 'institution_id', 'title', 'type', 'status', 'reference', 'signed_at', 'start_date', 'end_date', 'objectives', 'parties', 'commitments', 'signatories', 'responsible_persons', 'is_primary', 'created_by', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('news_posts', ['uuid', 'slug', 'title', 'excerpt', 'body', 'category', 'published_at', 'is_featured', 'author_id', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('newsletter_issues', ['uuid', 'subject', 'body', 'locale', 'status', 'recipients_count', 'sent_count', 'failed_count', 'batch_id', 'created_by', 'sent_by', 'started_at', 'finished_at']))->toBeTrue()
        ->and(Schema::hasColumns('point_entries', ['uuid', 'institution_id', 'user_id', 'source', 'points', 'quantity', 'subject_type', 'subject_id', 'reason', 'awarded_by', 'created_at']))->toBeTrue()
        ->and(Schema::hasColumn('point_entries', 'updated_at'))->toBeFalse()
        ->and(Schema::hasColumns('badges', ['uuid', 'key', 'name', 'description', 'icon', 'color', 'metric', 'threshold', 'is_active', 'sort_order', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('badge_user', ['badge_id', 'user_id', 'awarded_at', 'awarded_by', 'reason']))->toBeTrue()
        ->and(Schema::hasColumns('certificates', ['uuid', 'code', 'institution_id', 'user_id', 'type', 'subject_type', 'subject_id', 'holder_name', 'title', 'hours', 'issued_at', 'issued_by', 'revoked_at', 'revoked_by', 'revocation_reason']))->toBeTrue();
});

it('keeps the ledger, the badge holders and the certificate codes unique', function (): void {
    CurrentInstitution::instance()->runUnrestricted(function (): void {
        $student = User::factory()->student()->create();
        $event = Event::factory()->create();

        PointEntry::factory()->forUser($student)->forSubject(PointSource::EventAttended, $event)->create();
        expect(fn () => PointEntry::factory()->forUser($student)->forSubject(PointSource::EventAttended, $event)->create())
            ->toThrow(QueryException::class);

        PointEntry::factory()->forUser($student)->count(2)->create();
        expect(PointEntry::query()->where('user_id', $student->id)->where('source', PointSource::Manual->value)->count())->toBe(2);

        $badge = Badge::factory()->create();
        $student->badges()->attach($badge->id, ['awarded_at' => now()]);
        expect(fn () => $student->badges()->attach($badge->id, ['awarded_at' => now()]))->toThrow(QueryException::class);

        $certificate = Certificate::factory()->forUser($student)->create();
        expect(fn () => Certificate::factory()->forUser($student)->create(['code' => $certificate->code]))->toThrow(QueryException::class);
    });
});

it('describes the enums of the contract', function (): void {
    expect(TalentVisibility::Private->rank())->toBe(0)
        ->and(TalentVisibility::Institution->rank())->toBe(1)
        ->and(TalentVisibility::Partners->rank())->toBe(2)
        ->and(TalentVisibility::Public->rank())->toBe(3)
        ->and(TalentVisibility::Partners->visibleToPartners())->toBeTrue()
        ->and(TalentVisibility::Institution->visibleToPartners())->toBeFalse()
        ->and(TalentVisibility::Public->isPublic())->toBeTrue()
        ->and(TalentVisibility::atLeast(TalentVisibility::Partners))->toBe(['partners', 'public'])
        ->and(BadgeMetric::TotalPoints->source())->toBeNull()
        ->and(BadgeMetric::EventsAttended->source())->toBe(PointSource::EventAttended)
        ->and(BadgeMetric::VolunteerHours->source())->toBe(PointSource::VolunteerHours)
        ->and(BadgeMetric::ProjectsAccepted->source())->toBe(PointSource::ProjectAccepted)
        ->and(BadgeMetric::BestAnswers->source())->toBe(PointSource::BestAnswer)
        ->and(CertificateType::EventAttendance->subjectClass())->toBe(Event::class)
        ->and(CertificateType::VolunteerHours->subjectClass())->toBe(Initiative::class)
        ->and(CertificateType::ProjectAccepted->subjectClass())->toBe(Project::class)
        ->and(CertificateType::Manual->subjectClass())->toBeNull()
        ->and(PointSource::Manual->isAutomatic())->toBeFalse()
        ->and(PointSource::BestAnswer->configKey())->toBe('best_answer')
        ->and(PointSource::automatic())->toHaveCount(4)
        ->and(LeaderboardPeriod::AllTime->since())->toBeNull()
        ->and(LeaderboardPeriod::Month->since()?->toDateString())->toBe(now()->startOfMonth()->toDateString())
        ->and(NotificationCategory::Recognition->mailDefault())->toBeTrue()
        ->and(NotificationCategory::Recognition->mailLocked())->toBeFalse();
});

it('labels every Phase 8 enum case in every language', function (string $locale): void {
    app()->setLocale($locale);

    foreach ([TalentVisibility::class, TalentCategory::class, NewsCategory::class, NewsletterIssueStatus::class, PointSource::class, BadgeMetric::class, CertificateType::class, CertificateStatus::class, LeaderboardPeriod::class] as $enum) {
        foreach ($enum::cases() as $case) {
            expect($case->getLabel())->not->toStartWith('enums.');
        }
    }

    expect(NotificationCategory::Recognition->getLabel())->not->toStartWith('enums.')
        ->and(NotificationCategory::Recognition->description())->not->toStartWith('notifications.');
})->with(['ar', 'fr', 'en']);

it('relates the models to their members and subjects', function (): void {
    $world = OutreachWorld::create();

    CurrentInstitution::instance()->runUnrestricted(function () use ($world): void {
        $owner = $world->owner['a'];
        $badge = Badge::factory()->create();
        $owner->badges()->attach($badge->id, ['awarded_at' => now(), 'reason' => 'تميّز']);
        PointEntry::factory()->forUser($owner)->forSubject(PointSource::EventAttended, $world->event['a'])->create();
        Certificate::factory()->forUser($owner)->forEvent($world->event['a'])->create();

        $owner->refresh();

        expect($owner->talentProfile?->is($world->ownerProfile['a']))->toBeTrue()
            ->and($owner->pointEntries)->toHaveCount(1)
            ->and($owner->pointEntries->first()?->subject?->is($world->event['a']))->toBeTrue()
            ->and($owner->badges->first()?->pivot)->toBeInstanceOf(UserBadge::class)
            ->and($owner->badges->first()?->pivot->reason)->toBe('تميّز')
            ->and($badge->users()->first()?->is($owner))->toBeTrue()
            ->and($owner->certificates->first()?->subject?->is($world->event['a']))->toBeTrue()
            ->and($world->ownerProfile['a']->user?->is($owner))->toBeTrue()
            ->and($world->partnerAgreement->organization?->is($world->organization))->toBeTrue();
    });
});

it('scopes published news, the primary agreement and listed profiles', function (): void {
    $world = OutreachWorld::create();
    $scheduled = NewsPost::factory()->scheduled()->create();
    $trashed = NewsPost::factory()->create();
    $trashed->delete();

    expect(NewsPost::query()->published()->pluck('id')->all())->toBe([$world->publishedPost->id])
        ->and($world->publishedPost->isPublished())->toBeTrue()
        ->and($world->draftPost->isPublished())->toBeFalse()
        ->and($scheduled->isScheduled())->toBeTrue()
        ->and($world->publishedPost->url())->toEndWith('/news/launch-of-the-platform')
        ->and(Agreement::query()->primary()->first()?->is($world->primaryAgreement))->toBeTrue()
        ->and(Agreement::query()->forOrganization($world->organization->id)->pluck('id')->all())->toBe([$world->partnerAgreement->id]);

    CurrentInstitution::instance()->runUnrestricted(function () use ($world): void {
        $world->publicProfile['b']->update(['hidden_at' => now()]);
        TalentProfile::factory()->create(['headline' => null]);

        expect(TalentProfile::query()->listed()->count())->toBe(5)
            ->and(TalentProfile::query()->publicListing()->pluck('id')->all())->toBe([$world->publicProfile['a']->id])
            ->and($world->publicProfile['a']->isPublic())->toBeTrue()
            ->and($world->ownerProfile['a']->isPublic())->toBeFalse();
    });
});

it('applies the talent visibility rules of P8-B to every viewer', function (): void {
    $world = OutreachWorld::create();
    $world->publicProfile['a']->update(['hidden_at' => now()]);

    // The scope states the institution rule itself: read unrestricted so the result never depends on the request mode.
    $visible = fn (User $viewer): array => CurrentInstitution::instance()->runUnrestricted(
        fn (): array => TalentProfile::query()->visibleTo($viewer)->orderBy('id')->pluck('id')->all(),
    );
    $ids = fn (TalentProfile ...$profiles): array => collect($profiles)->pluck('id')->sort()->values()->all();

    expect($visible($world->outsider['a']))->toBe($ids($world->ownerProfile['a']))
        ->and($visible($world->owner['a']))->toBe($ids($world->ownerProfile['a']))
        ->and($visible($world->privateStudent['a']))->toBe($ids($world->ownerProfile['a'], $world->privateProfile['a']))
        ->and($visible($world->teacher['b']))->toBe($ids($world->ownerProfile['b'], $world->publicProfile['b']))
        ->and($visible($world->admin['a']))->toBe($ids($world->ownerProfile['a'], $world->publicProfile['a']))
        ->and($visible($world->partner))->toBe($ids($world->publicProfile['b']))
        ->and($visible($world->national))->toBe($ids($world->ownerProfile['a'], $world->publicProfile['a'], $world->ownerProfile['b'], $world->publicProfile['b']));

    $all = CurrentInstitution::instance()->runUnrestricted(fn () => TalentProfile::withoutInstitutionScope()->with('user')->get());

    foreach ($world->everyone() as $label => $viewer) {
        $listed = $visible($viewer);

        foreach ($all as $profile) {
            expect($profile->isVisibleTo($viewer))->toBe(in_array($profile->id, $listed, true), "Viewer {$label}, profile {$profile->id}");
        }
    }
});

it('generates and normalises certificate codes', function (): void {
    $codes = app(CertificateCode::class);
    $generated = collect(range(1, 50))->map(fn (): string => $codes->generate());

    expect($generated->unique())->toHaveCount(50);

    foreach ($generated as $code) {
        expect($code)->toMatch('/^ASR-[0-9A-HJKMNP-TV-Z]{4}-[0-9A-HJKMNP-TV-Z]{4}$/');
    }

    expect($codes->normalize('asr-7k3m-q9xz'))->toBe('ASR-7K3M-Q9XZ')
        ->and($codes->normalize(' ASR 7K3M Q9XZ '))->toBe('ASR-7K3M-Q9XZ')
        ->and($codes->normalize('7K3MQ9XZ'))->toBe('ASR-7K3M-Q9XZ')
        ->and($codes->normalize('ASR-7K3M-Q9XO'))->toBe('ASR-7K3M-Q9X0')
        ->and($codes->normalize('ASR-7K3M-Q9XU'))->toBeNull()
        ->and($codes->normalize('ASR-7K3M'))->toBeNull()
        ->and($codes->normalize('<script>'))->toBeNull()
        ->and(Certificate::generateCode())->toStartWith('ASR-');
});

it('computes certificate status and links', function (): void {
    $certificate = CurrentInstitution::instance()->runUnrestricted(fn (): Certificate => Certificate::factory()->create());
    $revoked = CurrentInstitution::instance()->runUnrestricted(fn (): Certificate => Certificate::factory()->revoked()->create());

    expect($certificate->status())->toBe(CertificateStatus::Valid)
        ->and($revoked->status())->toBe(CertificateStatus::Revoked)
        ->and($revoked->isRevoked())->toBeTrue()
        ->and($certificate->verifyUrl())->toEndWith('/verify/'.$certificate->code)
        ->and($certificate->printUrl())->toEndWith('/certificates/'.$certificate->uuid.'/print')
        ->and(NewsletterIssue::factory()->create()->canBeSent())->toBeTrue()
        ->and(NewsletterIssue::factory()->sent()->create()->isFinished())->toBeTrue();
});

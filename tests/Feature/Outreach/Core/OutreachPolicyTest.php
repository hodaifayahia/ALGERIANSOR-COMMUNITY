<?php

use App\Models\Agreement;
use App\Models\Badge;
use App\Models\Certificate;
use App\Models\NewsletterIssue;
use App\Models\NewsPost;
use App\Models\PointEntry;
use App\Models\TalentProfile;
use App\Models\User;
use App\Policies\AgreementPolicy;
use App\Policies\BadgePolicy;
use App\Policies\CertificatePolicy;
use App\Policies\NewsletterIssuePolicy;
use App\Policies\NewsPostPolicy;
use App\Policies\PointEntryPolicy;
use App\Policies\TalentProfilePolicy;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Outreach\Support\OutreachWorld;

/*
 * Phase 8 policies (contract §5.2, ADR P8-B/P8-C): every ability per role, ownership, institution and module flag.
 */

beforeEach(function (): void {
    $this->world = OutreachWorld::create();
});

/**
 * @param  array<int, mixed>  $arguments
 */
function outreachAllows(User $user, string $ability, mixed ...$arguments): bool
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): bool => Gate::forUser($user->fresh() ?? $user)->allows($ability, $arguments));
}

it('registers a policy for every Phase 8 model', function (string $model, string $policy): void {
    expect(Gate::getPolicyFor($model))->toBeInstanceOf($policy);
})->with([
    [TalentProfile::class, TalentProfilePolicy::class],
    [Agreement::class, AgreementPolicy::class],
    [NewsPost::class, NewsPostPolicy::class],
    [NewsletterIssue::class, NewsletterIssuePolicy::class],
    [PointEntry::class, PointEntryPolicy::class],
    [Badge::class, BadgePolicy::class],
    [Certificate::class, CertificatePolicy::class],
]);

it('lets students own one talent profile and members read the directory', function (): void {
    $w = $this->world;

    expect(outreachAllows($w->outsider['a'], 'create', TalentProfile::class))->toBeTrue()
        ->and(outreachAllows($w->owner['a'], 'create', TalentProfile::class))->toBeFalse()
        ->and(outreachAllows($w->teacher['a'], 'create', TalentProfile::class))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'create', TalentProfile::class))->toBeFalse()
        ->and(outreachAllows($w->owner['a'], 'update', $w->ownerProfile['a']))->toBeTrue()
        ->and(outreachAllows($w->owner['a'], 'delete', $w->ownerProfile['a']))->toBeTrue()
        ->and(outreachAllows($w->outsider['a'], 'update', $w->ownerProfile['a']))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'update', $w->ownerProfile['a']))->toBeFalse();

    foreach (['outsider', 'teacher', 'admin'] as $role) {
        expect(outreachAllows($w->{$role}['a'], 'viewAny', TalentProfile::class))->toBeTrue("{$role} viewAny")
            ->and(outreachAllows($w->{$role}['a'], 'view', $w->ownerProfile['a']))->toBeTrue("{$role} view same")
            ->and(outreachAllows($w->{$role}['a'], 'view', $w->ownerProfile['b']))->toBeFalse("{$role} view other")
            ->and(outreachAllows($w->{$role}['a'], 'view', $w->privateProfile['a']))->toBeFalse("{$role} view private")
            ->and(outreachAllows($w->{$role}['a'], 'downloadPortfolio', $w->privateProfile['a']))->toBeFalse("{$role} files private");
    }

    expect(outreachAllows($w->privateStudent['a'], 'view', $w->privateProfile['a']))->toBeTrue()
        ->and(outreachAllows($w->partner, 'viewAny', TalentProfile::class))->toBeTrue()
        ->and(outreachAllows($w->partner, 'view', $w->ownerProfile['a']))->toBeFalse()
        ->and(outreachAllows($w->partner, 'view', $w->publicProfile['b']))->toBeTrue()
        ->and(outreachAllows($w->national, 'view', $w->ownerProfile['b']))->toBeTrue()
        ->and(outreachAllows($w->mediaCell, 'viewAny', TalentProfile::class))->toBeTrue();
});

it('lets administrators of the institution hide profiles that stay visible to their owner only', function (): void {
    $w = $this->world;

    expect(outreachAllows($w->admin['a'], 'hide', $w->ownerProfile['a']))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'hide', $w->ownerProfile['b']))->toBeFalse()
        ->and(outreachAllows($w->national, 'hide', $w->ownerProfile['b']))->toBeTrue()
        ->and(outreachAllows($w->teacher['a'], 'hide', $w->ownerProfile['a']))->toBeFalse();

    CurrentInstitution::instance()->runUnrestricted(fn () => $w->ownerProfile['a']->update(['hidden_at' => now()]));

    expect(outreachAllows($w->outsider['a'], 'view', $w->ownerProfile['a']->fresh()))->toBeFalse()
        ->and(outreachAllows($w->owner['a'], 'view', $w->ownerProfile['a']->fresh()))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'view', $w->ownerProfile['a']->fresh()))->toBeTrue();
});

it('closes talents when the module is off, except for the owner', function (): void {
    $w = $this->world;
    OutreachWorld::moduleOff('talents');

    expect(outreachAllows($w->outsider['a'], 'viewAny', TalentProfile::class))->toBeFalse()
        ->and(outreachAllows($w->outsider['a'], 'create', TalentProfile::class))->toBeFalse()
        ->and(outreachAllows($w->outsider['a'], 'view', $w->ownerProfile['a']))->toBeFalse()
        ->and(outreachAllows($w->partner, 'viewAny', TalentProfile::class))->toBeFalse()
        ->and(outreachAllows($w->owner['a'], 'update', $w->ownerProfile['a']))->toBeFalse()
        ->and(outreachAllows($w->owner['a'], 'view', $w->ownerProfile['a']))->toBeTrue();
});

it('gives the agreements registry to national administrators, linked agreements to institution administrators and own agreements to partners', function (): void {
    $w = $this->world;

    foreach (['viewAny' => Agreement::class, 'create' => Agreement::class, 'deleteAny' => Agreement::class] as $ability => $argument) {
        expect(outreachAllows($w->national, $ability, $argument))->toBeTrue();
    }

    expect(outreachAllows($w->national, 'update', $w->otherAgreement))->toBeTrue()
        ->and(outreachAllows($w->national, 'markPrimary', $w->otherAgreement))->toBeTrue()
        ->and(outreachAllows($w->national, 'viewResponsiblePersons', $w->partnerAgreement))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'viewAny', Agreement::class))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'view', $w->partnerAgreement))->toBeTrue()
        ->and(outreachAllows($w->admin['b'], 'view', $w->partnerAgreement))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'view', $w->otherAgreement))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'update', $w->partnerAgreement))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'viewResponsiblePersons', $w->partnerAgreement))->toBeFalse()
        ->and(outreachAllows($w->partner, 'viewOwn', $w->partnerAgreement))->toBeTrue()
        ->and(outreachAllows($w->partner, 'downloadDocument', $w->partnerAgreement))->toBeTrue()
        ->and(outreachAllows($w->partner, 'viewOwn', $w->otherAgreement))->toBeFalse()
        ->and(outreachAllows($w->partner, 'downloadDocument', $w->otherAgreement))->toBeFalse()
        ->and(outreachAllows($w->partner, 'viewAny', Agreement::class))->toBeFalse()
        ->and(outreachAllows($w->partner, 'viewResponsiblePersons', $w->partnerAgreement))->toBeFalse()
        ->and(outreachAllows($w->mediaCell, 'viewAny', Agreement::class))->toBeFalse()
        ->and(outreachAllows($w->owner['a'], 'viewOwn', $w->partnerAgreement))->toBeFalse();

    OutreachWorld::moduleOff('agreements');

    expect(outreachAllows($w->partner, 'viewOwn', $w->partnerAgreement))->toBeFalse();
});

it('lets administrators and the media cell manage news, never the media cell permanently', function (): void {
    $w = $this->world;

    foreach (['viewAny', 'create', 'deleteAny'] as $ability) {
        expect(outreachAllows($w->national, $ability, NewsPost::class))->toBeTrue()
            ->and(outreachAllows($w->mediaCell, $ability, NewsPost::class))->toBeTrue()
            ->and(outreachAllows($w->admin['a'], $ability, NewsPost::class))->toBeFalse()
            ->and(outreachAllows($w->owner['a'], $ability, NewsPost::class))->toBeFalse();
    }

    expect(outreachAllows($w->mediaCell, 'update', $w->publishedPost))->toBeTrue()
        ->and(outreachAllows($w->mediaCell, 'publish', $w->draftPost))->toBeTrue()
        ->and(outreachAllows($w->mediaCell, 'restore', $w->publishedPost))->toBeTrue()
        ->and(outreachAllows($w->mediaCell, 'forceDelete', $w->publishedPost))->toBeFalse()
        ->and(outreachAllows($w->national, 'forceDelete', $w->publishedPost))->toBeTrue();
});

it('keeps the newsletter to administrators and sends an issue once', function (): void {
    $w = $this->world;
    $draft = NewsletterIssue::factory()->create();
    $sent = NewsletterIssue::factory()->sent()->create();

    expect(outreachAllows($w->national, 'viewAny', NewsletterIssue::class))->toBeTrue()
        ->and(outreachAllows($w->national, 'update', $draft))->toBeTrue()
        ->and(outreachAllows($w->national, 'delete', $draft))->toBeTrue()
        ->and(outreachAllows($w->national, 'send', $draft))->toBeTrue()
        ->and(outreachAllows($w->national, 'sendTest', $draft))->toBeTrue()
        ->and(outreachAllows($w->national, 'update', $sent))->toBeFalse()
        ->and(outreachAllows($w->national, 'delete', $sent))->toBeFalse()
        ->and(outreachAllows($w->national, 'send', $sent))->toBeFalse()
        ->and(outreachAllows($w->national, 'view', $sent))->toBeTrue();

    foreach ([$w->mediaCell, $w->admin['a'], $w->owner['a'], $w->partner] as $user) {
        expect(outreachAllows($user, 'viewAny', NewsletterIssue::class))->toBeFalse()
            ->and(outreachAllows($user, 'send', $draft))->toBeFalse();
    }

    OutreachWorld::moduleOff('newsletter');

    expect(outreachAllows($w->national, 'send', $draft))->toBeFalse()
        ->and(outreachAllows($w->national, 'sendTest', $draft))->toBeTrue();
});

it('keeps the points ledger append-only and scoped to the institution', function (): void {
    $w = $this->world;
    $entry = CurrentInstitution::instance()->runUnrestricted(fn (): PointEntry => PointEntry::factory()->forUser($w->owner['a'])->create());

    expect(outreachAllows($w->owner['a'], 'view', $entry))->toBeTrue()
        ->and(outreachAllows($w->outsider['a'], 'view', $entry))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'view', $entry))->toBeTrue()
        ->and(outreachAllows($w->admin['b'], 'view', $entry))->toBeFalse()
        ->and(outreachAllows($w->national, 'view', $entry))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'create', PointEntry::class))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'adjust', PointEntry::class, $w->owner['a']))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'adjust', PointEntry::class, $w->owner['b']))->toBeFalse()
        ->and(outreachAllows($w->national, 'adjust', PointEntry::class, $w->owner['b']))->toBeTrue()
        ->and(outreachAllows($w->national, 'update', $entry))->toBeFalse()
        ->and(outreachAllows($w->national, 'delete', $entry))->toBeFalse()
        ->and(outreachAllows($w->owner['a'], 'create', PointEntry::class))->toBeFalse();

    OutreachWorld::moduleOff('gamification');

    expect(outreachAllows($w->admin['a'], 'create', PointEntry::class))->toBeFalse();
});

it('lets administrators award badges within their institution', function (): void {
    $w = $this->world;
    $badge = Badge::factory()->manual()->create();

    expect(outreachAllows($w->national, 'create', Badge::class))->toBeTrue()
        ->and(outreachAllows($w->national, 'update', $badge))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'viewAny', Badge::class))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'update', $badge))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'award', $badge, $w->owner['a']))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'revoke', $badge, $w->owner['a']))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'award', $badge, $w->owner['b']))->toBeFalse()
        ->and(outreachAllows($w->national, 'award', $badge, $w->owner['b']))->toBeTrue()
        ->and(outreachAllows($w->teacher['a'], 'award', $badge, $w->owner['a']))->toBeFalse()
        ->and(outreachAllows($w->mediaCell, 'viewAny', Badge::class))->toBeFalse();

    OutreachWorld::moduleOff('gamification');

    expect(outreachAllows($w->admin['a'], 'award', $badge, $w->owner['a']))->toBeFalse();
});

it('lets holders view and print their certificates and administrators issue and revoke them', function (): void {
    $w = $this->world;
    [$certificate, $revoked] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        Certificate::factory()->forUser($w->owner['a'])->create(),
        Certificate::factory()->forUser($w->owner['a'])->revoked()->create(),
    ]);

    expect(outreachAllows($w->owner['a'], 'view', $certificate))->toBeTrue()
        ->and(outreachAllows($w->owner['a'], 'print', $certificate))->toBeTrue()
        ->and(outreachAllows($w->outsider['a'], 'print', $certificate))->toBeFalse()
        ->and(outreachAllows($w->owner['a'], 'revoke', $certificate))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'view', $certificate))->toBeTrue()
        ->and(outreachAllows($w->admin['b'], 'view', $certificate))->toBeFalse()
        ->and(outreachAllows($w->admin['a'], 'create', Certificate::class))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'revoke', $certificate))->toBeTrue()
        ->and(outreachAllows($w->admin['a'], 'revoke', $revoked))->toBeFalse()
        ->and(outreachAllows($w->admin['b'], 'revoke', $certificate))->toBeFalse()
        ->and(outreachAllows($w->national, 'revoke', $certificate))->toBeTrue()
        ->and(outreachAllows($w->national, 'update', $certificate))->toBeFalse()
        ->and(outreachAllows($w->national, 'delete', $certificate))->toBeFalse()
        ->and(outreachAllows($w->teacher['a'], 'create', Certificate::class))->toBeFalse()
        ->and(outreachAllows($w->mediaCell, 'viewAny', Certificate::class))->toBeFalse();
});

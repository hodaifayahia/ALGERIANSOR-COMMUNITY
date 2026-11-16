<?php

use App\Console\Commands\PurgePartnerApplicationsCommand;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\Partners\NewPartnerApplication;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;

/*
 * Retention of partner applications (D22): withdrawn or deleted applications leave the trash after the account purge
 * period, rejected ones are erased after their retention period, unreviewed pending ones expire, and approved ones
 * lose their message, phone and position.
 */

beforeEach(function (): void {
    config([
        'asr.privacy.account_purge_after_days' => 30,
        'asr.partners.rejected_retention_days' => 180,
        'asr.partners.pending_retention_days' => 365,
        'asr.partners.approved_contact_retention_days' => 180,
    ]);
});

/**
 * @return int Number of activity entries about the application
 */
function partnerApplicationEntries(PartnerApplication $application, ?string $event = null): int
{
    return Activity::query()
        ->where('subject_type', $application->getMorphClass())
        ->where('subject_id', $application->getKey())
        ->when($event !== null, fn ($query) => $query->where('event', $event))
        ->count();
}

it('erases rejected applications once their retention period is over, with their audit entries', function (): void {
    $old = PartnerApplication::factory()->rejected()->create(['reviewed_at' => now()->subDays(181)]);
    $recent = PartnerApplication::factory()->rejected()->create(['reviewed_at' => now()->subDays(179)]);

    expect(partnerApplicationEntries($old))->toBeGreaterThan(0);

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    expect(PartnerApplication::withTrashed()->find($old->id))->toBeNull()
        ->and(partnerApplicationEntries($old))->toBe(0)
        ->and(PartnerApplication::query()->find($recent->id))->not->toBeNull();
});

it('erases the reviewers\' notifications about an erased application only', function (): void {
    $reviewer = createUser(Role::Admin);
    $old = PartnerApplication::factory()->rejected()->create(['reviewed_at' => now()->subDays(181)]);
    $kept = PartnerApplication::factory()->create();

    $reviewer->notifyNow(new NewPartnerApplication($old));
    $reviewer->notifyNow(new NewPartnerApplication($kept));

    expect($reviewer->notifications()->count())->toBe(2);

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    $remaining = $reviewer->notifications()->get();

    expect($remaining)->toHaveCount(1)
        ->and($remaining->sole()->data['viewData']['partner_application_uuid'])->toBe($kept->uuid);
});

it('erases withdrawn or deleted applications after the trash period', function (): void {
    $old = PartnerApplication::factory()->create();
    $old->delete();
    $old->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();

    $recent = PartnerApplication::factory()->create();
    $recent->delete();

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    expect(PartnerApplication::withTrashed()->find($old->id))->toBeNull()
        ->and(PartnerApplication::onlyTrashed()->find($recent->id))->not->toBeNull();
});

it('expires pending applications nobody reviewed', function (): void {
    $stale = PartnerApplication::factory()->create(['created_at' => now()->subDays(366)]);
    $fresh = PartnerApplication::factory()->create(['created_at' => now()->subDays(364)]);

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    expect($stale->refresh()->trashed())->toBeTrue()
        ->and(partnerApplicationEntries($stale, PurgePartnerApplicationsCommand::EVENT_EXPIRED))->toBe(1)
        ->and(partnerApplicationEntries($stale, 'deleted'))->toBe(0)
        ->and($fresh->refresh()->trashed())->toBeFalse();
});

it('anonymises the contact details of approved applications without logging them', function (): void {
    $old = PartnerApplication::factory()->approved()->create([
        'reviewed_at' => now()->subDays(181),
        'message' => 'Message personnel.',
        'contact_phone' => '+213 555 00 00 00',
        'contact_role' => 'Directrice',
        'contact_email' => 'kept@example.com',
    ]);
    $recent = PartnerApplication::factory()->approved()->create([
        'reviewed_at' => now()->subDays(10),
        'message' => 'Encore utile.',
    ]);

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    $old->refresh();

    expect($old->message)->toBeNull()
        ->and($old->contact_phone)->toBeNull()
        ->and($old->contact_role)->toBeNull()
        ->and($old->contact_email)->toBe('kept@example.com')
        ->and($old->contact_anonymised_at)->not->toBeNull()
        ->and($recent->refresh()->message)->toBe('Encore utile.');

    $entry = Activity::query()
        ->where('subject_type', $old->getMorphClass())
        ->where('subject_id', $old->id)
        ->where('event', PurgePartnerApplicationsCommand::EVENT_CONTACT_ANONYMISED)
        ->sole();

    expect($entry->properties->toArray())->toBe([])
        ->and($entry->causer_id)->toBeNull()
        ->and($entry->institution_id)->toBeNull();

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    expect(partnerApplicationEntries($old, PurgePartnerApplicationsCommand::EVENT_CONTACT_ANONYMISED))->toBe(1);
});

it('erases approved applications whose partner account no longer exists once the contact retention period is over', function (): void {
    $orphaned = PartnerApplication::factory()->approved()->create(['reviewed_at' => now()->subDays(181)]);
    $recentOrphan = PartnerApplication::factory()->approved()->create(['reviewed_at' => now()->subDays(10)]);
    $withAccount = PartnerApplication::factory()->approved()->create(['reviewed_at' => now()->subDays(181)]);
    $orphaned->forceFill(['user_id' => null])->saveQuietly();
    $recentOrphan->forceFill(['user_id' => null])->saveQuietly();

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    expect(PartnerApplication::withTrashed()->find($orphaned->id))->toBeNull()
        ->and(partnerApplicationEntries($orphaned))->toBe(0)
        ->and(PartnerApplication::query()->find($recentOrphan->id))->not->toBeNull()
        ->and(PartnerApplication::query()->find($withAccount->id))->not->toBeNull();
});

it('runs unrestricted whatever the institution view', function (): void {
    CurrentInstitution::instance()->restrictTo(null);
    $old = PartnerApplication::factory()->rejected()->create(['reviewed_at' => now()->subDays(200)]);

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    expect(PartnerApplication::withTrashed()->find($old->id))->toBeNull();
});

it('keeps the organisation and the partner account when an approved application is erased', function (): void {
    $application = PartnerApplication::factory()->approved()->create();
    $application->delete();
    $application->forceFill(['deleted_at' => now()->subDays(40)])->saveQuietly();

    $this->artisan('asr:purge-partner-applications')->assertSuccessful();

    expect(PartnerApplication::withTrashed()->find($application->id))->toBeNull()
        ->and(User::withoutInstitutionScope()->find($application->user_id))->not->toBeNull();
});

it('is scheduled daily at 03:30 on one server without overlapping', function (): void {
    $event = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'asr:purge-partner-applications'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('30 3 * * *')
        ->and($event->onOneServer)->toBeTrue()
        ->and($event->withoutOverlapping)->toBeTrue();
});

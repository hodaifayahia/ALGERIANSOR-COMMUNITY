<?php

use App\Enums\ContactMessageStatus;
use App\Enums\ConversionEventType;
use App\Enums\Role;
use App\Models\Activity;
use App\Models\ContactMessage;
use App\Models\ConversionEvent;
use App\Models\NewsletterSubscriber;
use App\Notifications\PublicSite\NewContactMessage;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/*
 * `asr:purge-public-data` (Phase 3 contract §8.4, Law 18-07): each retention rule at its boundary, including open
 * contact messages after twice the retention period, with the audit entries and bell entries of erased messages.
 */

beforeEach(function (): void {
    config([
        'asr.privacy.newsletter_pending_days' => 7,
        'asr.privacy.contact_retention_days' => 365,
        'asr.privacy.contact_trash_days' => 30,
        'asr.privacy.conversion_retention_days' => 395,
    ]);
});

function purgeContactMessage(ContactMessageStatus $status, int $daysAgo): ContactMessage
{
    $message = ContactMessage::factory()->status($status)->create();
    $message->forceFill(['created_at' => now()->subDays($daysAgo)])->saveQuietly();

    return $message;
}

it('erases unconfirmed newsletter addresses after the pending period only', function (): void {
    $expired = NewsletterSubscriber::factory()->create(['consented_at' => now()->subDays(7)->subMinute()]);
    $recent = NewsletterSubscriber::factory()->create(['consented_at' => now()->subDays(7)->addMinute()]);
    $confirmedLongAgo = NewsletterSubscriber::factory()->confirmed()->create(['consented_at' => now()->subYears(2)]);

    $this->artisan('asr:purge-public-data')->assertSuccessful();

    expect(NewsletterSubscriber::query()->pluck('id')->all())->toEqualCanonicalizing([$recent->id, $confirmedLongAgo->id])
        ->and(NewsletterSubscriber::query()->whereKey($expired->id)->exists())->toBeFalse();
});

it('erases handled contact messages after the retention period', function (ContactMessageStatus $status): void {
    $old = purgeContactMessage($status, 366);
    $kept = purgeContactMessage($status, 364);

    $this->artisan('asr:purge-public-data')->assertSuccessful();

    expect(ContactMessage::withTrashed()->whereKey($old->id)->exists())->toBeFalse()
        ->and(ContactMessage::withTrashed()->whereKey($kept->id)->exists())->toBeTrue();
})->with([ContactMessageStatus::Answered, ContactMessageStatus::Closed, ContactMessageStatus::Spam]);

it('erases open contact messages only after twice the retention period', function (ContactMessageStatus $status): void {
    $pastOnePeriod = purgeContactMessage($status, 400);
    $pastTwoPeriods = purgeContactMessage($status, 731);

    $this->artisan('asr:purge-public-data')->assertSuccessful();

    expect(ContactMessage::withTrashed()->whereKey($pastOnePeriod->id)->exists())->toBeTrue()
        ->and(ContactMessage::withTrashed()->whereKey($pastTwoPeriods->id)->exists())->toBeFalse();
})->with([ContactMessageStatus::New, ContactMessageStatus::InProgress]);

it('erases messages that stayed in the trash longer than the trash period', function (): void {
    $longInTrash = ContactMessage::factory()->create();
    $longInTrash->delete();
    $longInTrash->forceFill(['deleted_at' => now()->subDays(31)])->saveQuietly();

    $recentlyTrashed = ContactMessage::factory()->create();
    $recentlyTrashed->delete();
    $recentlyTrashed->forceFill(['deleted_at' => now()->subDays(29)])->saveQuietly();

    $this->artisan('asr:purge-public-data')->assertSuccessful();

    expect(ContactMessage::withTrashed()->whereKey($longInTrash->id)->exists())->toBeFalse()
        ->and(ContactMessage::withTrashed()->whereKey($recentlyTrashed->id)->exists())->toBeTrue();
});

it('erases the audit entries and bell entries of an erased message', function (): void {
    $admin = createUser(Role::Admin);
    $message = ContactMessage::factory()->create();
    $admin->notify(new NewContactMessage($message));
    $message->forceFill(['status' => ContactMessageStatus::Closed])->save();
    $message->forceFill(['created_at' => now()->subDays(400)])->saveQuietly();

    $kept = ContactMessage::factory()->create();
    $admin->notify(new NewContactMessage($kept));

    expect(DB::table('notifications')->count())->toBe(2);

    $this->artisan('asr:purge-public-data')->assertSuccessful();

    expect(Activity::query()->withoutGlobalScopes()->where('subject_type', $message->getMorphClass())->where('subject_id', $message->id)->exists())->toBeFalse()
        ->and(DB::table('notifications')->count())->toBe(1)
        ->and(data_get(json_decode((string) DB::table('notifications')->value('data'), true), 'viewData.'.NewContactMessage::UUID_KEY))->toBe($kept->uuid);
});

it('erases conversion events after their retention period', function (): void {
    $old = tap((new ConversionEvent)->forceFill(['event' => ConversionEventType::PageView, 'created_at' => now()->subDays(396)]))->save();
    $recent = tap((new ConversionEvent)->forceFill(['event' => ConversionEventType::PageView, 'created_at' => now()->subDays(394)]))->save();

    $this->artisan('asr:purge-public-data')
        ->expectsOutputToContain('1 conversion events erased')
        ->assertSuccessful();

    expect(ConversionEvent::query()->pluck('id')->all())->toBe([$recent->id])
        ->and(ConversionEvent::query()->whereKey($old->id)->exists())->toBeFalse();
});

it('prints the counts', function (): void {
    purgeContactMessage(ContactMessageStatus::Closed, 400);
    NewsletterSubscriber::factory()->create(['consented_at' => now()->subDays(10)]);

    $this->artisan('asr:purge-public-data')
        ->expectsOutputToContain('1 unconfirmed newsletter addresses, 1 handled contact messages, 0 open contact messages, 0 trashed contact messages, 0 conversion events erased')
        ->assertSuccessful();
});

it('is scheduled daily at 03:30', function (): void {
    Artisan::call('schedule:list');

    expect(Artisan::output())->toMatch('/30\s+3\s+\*\s+\*\s+\*\s+php artisan asr:purge-public-data/');
});

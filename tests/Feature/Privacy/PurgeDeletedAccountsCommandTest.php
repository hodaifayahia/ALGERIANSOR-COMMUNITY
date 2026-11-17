<?php

use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Models\UserProfile;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Notifications\Partners\NewPartnerApplication;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/*
 * `php artisan asr:purge-deleted-accounts` (App\Console\Commands\PurgeDeletedAccountsCommand).
 */

/**
 * Soft-delete the account as if it had been deleted the given number of days ago.
 */
function deleteAccountDaysAgo(User $user, int $days): User
{
    $user->delete();
    $user->forceFill(['deleted_at' => now()->subDays($days)])->saveQuietly();

    return $user;
}

it('erases accounts deleted more than the retention period ago, with their data', function (): void {
    $this->freezeTime();
    Storage::fake('local');
    Storage::fake('public');
    config(['asr.privacy.account_purge_after_days' => 30]);

    $member = createUser(Role::Student);
    $media = $member->addMedia(UploadedFile::fake()->image('portrait.jpg', 300, 300))->toMediaCollection(User::AVATAR_COLLECTION);
    $member->causes()->attach(Cause::factory()->create());
    $member->createToken('mobile');
    $member->notifications()->create(['id' => (string) Str::uuid(), 'type' => 'test', 'data' => ['message' => 'Bienvenue']]);
    DB::table('sessions')->insert(['id' => 'session-of-member', 'user_id' => $member->id, 'payload' => '', 'last_activity' => now()->timestamp]);
    DB::table('password_reset_tokens')->insert(['email' => $member->email, 'token' => 'hashed-token', 'created_at' => now()]);
    $faculty = Faculty::factory()->create();
    $entryByMember = activity()->performedOn($faculty)->causedBy($member)->event('updated')->log('updated');
    $entryAboutMember = activity()->performedOn($member)->causedBy($member)->event('updated')->log('updated');
    $thumbnailPath = (string) $media->getPathRelativeToRoot('thumb');
    deleteAccountDaysAgo($member, 31);

    $this->artisan('asr:purge-deleted-accounts')->assertSuccessful();

    $this->assertDatabaseMissing('users', ['id' => $member->id]);
    $this->assertDatabaseMissing(UserProfile::class, ['user_id' => $member->id]);
    $this->assertDatabaseMissing('cause_user', ['user_id' => $member->id]);
    $this->assertDatabaseMissing('media', ['id' => $media->id]);
    $this->assertDatabaseMissing('personal_access_tokens', ['tokenable_id' => $member->id]);
    $this->assertDatabaseMissing('notifications', ['notifiable_id' => $member->id]);
    $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $member->email]);
    $this->assertModelMissing($entryAboutMember);
    $this->assertDatabaseMissing('activity_log', ['subject_type' => $member->getMorphClass(), 'subject_id' => $member->id]);
    Storage::disk('public')->assertMissing($thumbnailPath);

    expect($entryByMember->refresh())
        ->causer_id->toBeNull()
        ->causer_type->toBeNull()
        ->subject_id->toBe($faculty->id);
});

it('erases the notifications other members received about the account', function (): void {
    $this->freezeTime();
    config(['asr.privacy.account_purge_after_days' => 30]);
    $admin = createUser(Role::Admin);
    $member = createUser(Role::Teacher);
    $otherMember = createUser(Role::Teacher);
    $storeForAdmin = fn (string $type, array $data): DatabaseNotification => $admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => $type,
        'data' => $data,
    ]);
    $awaitingApproval = $storeForAdmin(NewTeacherAwaitingApproval::class, (new NewTeacherAwaitingApproval($member))->toDatabase($admin));
    $payloadWithoutReviewLink = (new NewTeacherAwaitingApproval($member))->toDatabase($admin);
    $payloadWithoutReviewLink['actions'] = [];
    $withoutReviewLink = $storeForAdmin(NewTeacherAwaitingApproval::class, $payloadWithoutReviewLink);
    $aboutOtherMember = $storeForAdmin(NewTeacherAwaitingApproval::class, (new NewTeacherAwaitingApproval($otherMember))->toDatabase($admin));
    $unrelated = $storeForAdmin('test', ['message' => 'Export prêt']);
    deleteAccountDaysAgo($member, 31);

    $this->artisan('asr:purge-deleted-accounts')->assertSuccessful();

    $this->assertModelMissing($awaitingApproval);
    $this->assertModelMissing($withoutReviewLink);
    $this->assertModelExists($aboutOtherMember);
    $this->assertModelExists($unrelated);
});

it('erases the partner application that created a purged partner account, with its audit entries and bell entries', function (): void {
    $this->freezeTime();
    config(['asr.privacy.account_purge_after_days' => 30]);
    $admin = createUser(Role::Admin);
    $organization = Organization::factory()->create();
    $partner = User::factory()->partner($organization)->create(['email' => 'nadia.partner@example.com']);
    $application = PartnerApplication::factory()->approved($organization, $partner)->create([
        'contact_name' => 'Nadia Belkacem',
        'contact_name_ar' => 'نادية بلقاسم',
        'contact_email' => 'nadia.partner@example.com',
    ]);
    $otherApplication = PartnerApplication::factory()->approved()->create();
    $reviewEntry = activity()->performedOn($application)->causedBy($admin)->event('approved')->log('approved');
    $bellEntry = $admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NewPartnerApplication::class,
        'data' => (new NewPartnerApplication($application))->toDatabase($admin),
    ]);
    $bellEntryAboutOther = $admin->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => NewPartnerApplication::class,
        'data' => (new NewPartnerApplication($otherApplication))->toDatabase($admin),
    ]);
    deleteAccountDaysAgo($partner, 31);

    $this->artisan('asr:purge-deleted-accounts')->assertSuccessful();

    $this->assertDatabaseMissing('users', ['id' => $partner->id]);
    $this->assertDatabaseMissing('partner_applications', ['id' => $application->id]);
    $this->assertDatabaseMissing('partner_applications', ['contact_email' => 'nadia.partner@example.com']);
    $this->assertDatabaseMissing('partner_applications', ['contact_name' => 'Nadia Belkacem']);
    $this->assertModelMissing($reviewEntry);
    $this->assertModelMissing($bellEntry);
    $this->assertModelExists($bellEntryAboutOther);
    $this->assertModelExists($otherApplication);
    $this->assertModelExists($organization);
});

it('keeps accounts that are still within the retention period', function (): void {
    $this->freezeTime();
    config(['asr.privacy.account_purge_after_days' => 30]);
    $recentlyDeleted = deleteAccountDaysAgo(createUser(Role::Student), 29);
    $activeMember = createUser(Role::Teacher);

    $this->artisan('asr:purge-deleted-accounts')->assertSuccessful();

    $this->assertSoftDeleted($recentlyDeleted);
    $this->assertNotSoftDeleted($activeMember);
});

it('follows the configured retention period', function (): void {
    $this->freezeTime();
    config(['asr.privacy.account_purge_after_days' => 7]);
    $expired = deleteAccountDaysAgo(createUser(Role::Student), 8);
    $notYet = deleteAccountDaysAgo(createUser(Role::Student), 6);

    $this->artisan('asr:purge-deleted-accounts')->assertSuccessful();

    $this->assertDatabaseMissing('users', ['id' => $expired->id]);
    $this->assertSoftDeleted($notYet);
});

it('runs every day', function (): void {
    Artisan::call('schedule:list');

    expect(Artisan::output())->toMatch('/15\s+3 \* \* \*\s+php artisan asr:purge-deleted-accounts/');
});

it('refuses to purge an account that has not been deleted', function (): void {
    $member = createUser(Role::Student);

    expect(fn () => app(PurgeDeletedAccount::class)->handle($member))->toThrow(LogicException::class);

    $this->assertNotSoftDeleted($member);
});

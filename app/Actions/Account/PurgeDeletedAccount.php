<?php

namespace App\Actions\Account;

use App\Models\Activity;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Notifications\Partners\NewPartnerApplication;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Erases a soft-deleted account for good (PurgeDeletedAccountsCommand): profile photo files, API tokens,
 * the member's notifications and those other members received about the account, sessions and password
 * reset tokens, the activity log entries about the member, the partner application that created the account,
 * then the account itself (the profile, causes, passkeys and organisation memberships follow through their
 * foreign keys, roles through spatie/laravel-permission).
 *
 * Activity log entries the member made on other records are kept for the audit trail, without the
 * member: their causer is set to null.
 */
class PurgeDeletedAccount
{
    /**
     * Database notifications sent to other members about an account (the administrators' "awaiting
     * approval" entry). Their payload names the member and carries the account's public UUID (the link
     * to the member's page and `viewData.member_uuid`), which is how the purge finds them.
     *
     * @var list<class-string>
     */
    private const array NOTIFICATIONS_ABOUT_THE_ACCOUNT = [
        NewTeacherAwaitingApproval::class,
    ];

    /**
     * Runs unrestricted: the purge must reach every activity entry and notification of the account whatever the
     * institution view of whoever triggers it (a national administrator switched to one institution, the console).
     *
     * @throws LogicException when the account is not soft-deleted
     */
    public function handle(User $user): void
    {
        if (! $user->trashed()) {
            throw new LogicException('Only deleted accounts can be purged.');
        }

        CurrentInstitution::instance()->runUnrestricted(function () use ($user): void {
            $this->purge($user);
        });
    }

    private function purge(User $user): void
    {
        // Files cannot be rolled back: remove the photo (original and conversions) before the database work.
        $user->deleteAllMedia();

        DB::transaction(function () use ($user): void {
            $morphClass = $user->getMorphClass();
            $userId = $user->getKey();

            Activity::query()
                ->where('causer_type', $morphClass)
                ->where('causer_id', $userId)
                ->update(['causer_type' => null, 'causer_id' => null]);

            Activity::query()
                ->where('subject_type', $morphClass)
                ->where('subject_id', $userId)
                ->delete();

            $user->tokens()->delete();
            $user->notifications()->delete();
            $this->deleteNotificationsAboutTheAccount($user);

            DB::table('sessions')->where('user_id', $userId)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();

            $this->erasePartnerApplications($user);

            // The account is gone for good: do not log one last entry carrying its name and e-mail.
            $user->disableLogging();
            $user->forceDelete();
        });
    }

    /**
     * The "Become a partner" applications that led to a partner account hold the contact person's name, e-mail,
     * phone and message: they are erased with the account (Law 18-07 right to erasure) the way the retention command
     * erases applications, with their audit entries and the reviewers' bell entries (NewPartnerApplication keeps the
     * application's UUID in `viewData.partner_application_uuid`). The organisation stays, with its own audit trail.
     */
    private function erasePartnerApplications(User $user): void
    {
        PartnerApplication::withTrashed()
            ->where('user_id', $user->getKey())
            ->get()
            ->each(function (PartnerApplication $application): void {
                Activity::query()
                    ->where('subject_type', $application->getMorphClass())
                    ->where('subject_id', $application->getKey())
                    ->delete();

                DB::table('notifications')
                    ->where('type', NewPartnerApplication::class)
                    ->where('data->viewData->partner_application_uuid', $application->uuid)
                    ->delete();

                activity()->withoutLogging(fn () => $application->forceDelete());
            });
    }

    /**
     * The notifications other members received about the account, whoever they were sent to. The UUID is
     * checked first: an empty or malformed value would turn the LIKE pattern into a match-all.
     */
    private function deleteNotificationsAboutTheAccount(User $user): void
    {
        if (! Str::isUuid($user->uuid)) {
            return;
        }

        DatabaseNotification::query()
            ->whereIn('type', self::NOTIFICATIONS_ABOUT_THE_ACCOUNT)
            ->where('data', 'like', '%'.$user->uuid.'%')
            ->delete();
    }
}

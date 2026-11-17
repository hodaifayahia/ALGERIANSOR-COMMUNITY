<?php

namespace App\Console\Commands;

use App\Enums\PartnerApplicationStatus;
use App\Models\Activity;
use App\Models\PartnerApplication;
use App\Notifications\Partners\NewPartnerApplication;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Daily (routes/console.php): retention of partner applications (Law 18-07, D22). Applicants have no account, so
 * their data is kept only as long as the review needs it:
 *
 * - withdrawn or deleted applications are erased once they have been in the trash for
 *   `asr.privacy.account_purge_after_days` days (the same trash period as accounts);
 * - rejected applications are erased `asr.partners.rejected_retention_days` days after the decision;
 * - pending applications nobody reviewed expire after `asr.partners.pending_retention_days` days (moved to the trash,
 *   `expired` entry), then follow the trash rule;
 * - approved applications lose their message, phone and position `asr.partners.approved_contact_retention_days` days
 *   after the approval (`contact_anonymised` entry, no values logged); the name and e-mail stay while the partner
 *   account exists, as they are that account's own data. Purging the account (PurgeDeletedAccount) erases its
 *   applications; as a safety net, approved applications that lost their account (`user_id` null) are erased here
 *   once the same period has passed.
 *
 * Erasing an application also erases its audit entries and the reviewers' notifications about it. Runs unrestricted:
 * applications are platform-level.
 */
#[Signature('asr:purge-partner-applications')]
#[Description('Apply the retention periods of partner applications (erase, expire, anonymise)')]
class PurgePartnerApplicationsCommand extends Command
{
    public const string EVENT_EXPIRED = 'expired';

    public const string EVENT_CONTACT_ANONYMISED = 'contact_anonymised';

    public function handle(): int
    {
        $counts = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
            'trashed' => $this->eraseTrashed(),
            'rejected' => $this->eraseRejected(),
            'orphaned' => $this->eraseOrphanedApproved(),
            'expired' => $this->expirePending(),
            'anonymised' => $this->anonymiseApproved(),
        ]);

        $this->components->info(sprintf(
            'Partner applications: %d erased from the trash, %d rejected erased, %d approved without account erased, %d pending expired, %d approved anonymised.',
            $counts['trashed'],
            $counts['rejected'],
            $counts['orphaned'],
            $counts['expired'],
            $counts['anonymised'],
        ));

        return self::SUCCESS;
    }

    protected function eraseTrashed(): int
    {
        return $this->erase(
            PartnerApplication::onlyTrashed()
                ->where('deleted_at', '<', $this->cutoff('asr.privacy.account_purge_after_days')),
        );
    }

    protected function eraseRejected(): int
    {
        return $this->erase(
            PartnerApplication::withTrashed()
                ->where('status', PartnerApplicationStatus::Rejected->value)
                ->where('reviewed_at', '<', $this->cutoff('asr.partners.rejected_retention_days')),
        );
    }

    /**
     * Approved applications whose partner account no longer exists (the foreign key nulls `user_id` when an account
     * is removed outside PurgeDeletedAccount): nothing justifies keeping the contact's name and e-mail any more.
     */
    protected function eraseOrphanedApproved(): int
    {
        return $this->erase(
            PartnerApplication::withTrashed()
                ->where('status', PartnerApplicationStatus::Approved->value)
                ->whereNull('user_id')
                ->where('reviewed_at', '<', $this->cutoff('asr.partners.approved_contact_retention_days')),
        );
    }

    protected function expirePending(): int
    {
        $expired = 0;

        PartnerApplication::query()
            ->pending()
            ->where('created_at', '<', $this->cutoff('asr.partners.pending_retention_days'))
            ->chunkById(100, function (Collection $applications) use (&$expired): void {
                foreach ($applications as $application) {
                    activity()->withoutLogging(fn () => $application->delete());

                    activity()
                        ->performedOn($application)
                        ->event(self::EVENT_EXPIRED)
                        ->log(self::EVENT_EXPIRED);

                    $expired++;
                }
            });

        return $expired;
    }

    protected function anonymiseApproved(): int
    {
        $anonymised = 0;

        PartnerApplication::withTrashed()
            ->where('status', PartnerApplicationStatus::Approved->value)
            ->whereNull('contact_anonymised_at')
            ->where('reviewed_at', '<', $this->cutoff('asr.partners.approved_contact_retention_days'))
            ->chunkById(100, function (Collection $applications) use (&$anonymised): void {
                foreach ($applications as $application) {
                    activity()->withoutLogging(fn () => $application->forceFill([
                        'message' => null,
                        'contact_phone' => null,
                        'contact_role' => null,
                        'contact_anonymised_at' => now(),
                    ])->save());

                    activity()
                        ->performedOn($application)
                        ->event(self::EVENT_CONTACT_ANONYMISED)
                        ->log(self::EVENT_CONTACT_ANONYMISED);

                    $anonymised++;
                }
            });

        return $anonymised;
    }

    /**
     * Force-deletes the applications and their audit entries.
     *
     * @param  Builder<PartnerApplication>  $query
     */
    protected function erase(Builder $query): int
    {
        $erased = 0;

        $query->chunkById(100, function (Collection $applications) use (&$erased): void {
            foreach ($applications as $application) {
                self::eraseApplication($application);

                $erased++;
            }
        });

        return $erased;
    }

    /**
     * Erases one application completely: its audit entries, the reviewers' bell entries about it, then the row,
     * without writing a last entry (Law 18-07). Shared by this command and the admin panel's permanent deletion.
     */
    public static function eraseApplication(PartnerApplication $application): void
    {
        Activity::query()
            ->withoutGlobalScopes()
            ->where('subject_type', $application->getMorphClass())
            ->where('subject_id', $application->getKey())
            ->delete();

        self::eraseReviewerNotifications($application);

        activity()->withoutLogging(fn () => $application->forceDelete());
    }

    /**
     * The reviewers' bell entries about the application (NewPartnerApplication keeps its UUID in
     * `viewData.partner_application_uuid`) name the organisation, so they go with it. The `notifications` table is
     * platform-level (no institution column), hence the query builder.
     */
    protected static function eraseReviewerNotifications(PartnerApplication $application): void
    {
        DB::table('notifications')
            ->where('type', NewPartnerApplication::class)
            ->where('data->viewData->partner_application_uuid', $application->uuid)
            ->delete();
    }

    protected function cutoff(string $configKey): Carbon
    {
        return now()->subDays(max(0, (int) config($configKey)));
    }
}

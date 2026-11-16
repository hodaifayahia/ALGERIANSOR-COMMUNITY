<?php

namespace App\Actions\Partners;

use App\Enums\PartnerApplicationStatus;
use App\Models\PartnerApplication;
use App\Models\User;
use App\Notifications\Partners\PartnerApplicationRejected;
use Illuminate\Support\Facades\DB;

/**
 * Rejects a pending partner application with a reason (contract §5.3): the status, reason, reviewer and review date
 * are stored, one `rejected` audit entry replaces the generic "updated" one, and the applicant is told the reason
 * by e-mail (PartnerApplicationRejected). The scheduled purge erases the application after the retention period.
 */
class RejectPartnerApplication
{
    public const string EVENT_REJECTED = 'rejected';

    public function handle(PartnerApplication $application, string $reason, User $reviewer): void
    {
        abort_unless($reviewer->can('reject', $application), 403);

        $reason = trim($reason);

        if ($reason === '') {
            throw PartnerApplicationDecisionRefused::reasonRequired();
        }

        $application = DB::transaction(function () use ($application, $reason, $reviewer): PartnerApplication {
            $application = PartnerApplication::withTrashed()->lockForUpdate()->findOrFail($application->getKey());

            if (! $application->isPending() || $application->trashed()) {
                throw PartnerApplicationDecisionRefused::notPending();
            }

            activity()->withoutLogging(fn () => $application->forceFill([
                'status' => PartnerApplicationStatus::Rejected,
                'decision_note' => $reason,
                'reviewed_by' => $reviewer->getKey(),
                'reviewed_at' => now(),
            ])->save());

            activity()
                ->performedOn($application)
                ->causedBy($reviewer)
                ->event(self::EVENT_REJECTED)
                ->withChanges([
                    'attributes' => [
                        'status' => PartnerApplicationStatus::Rejected->value,
                        'decision_note' => $reason,
                    ],
                    'old' => ['status' => PartnerApplicationStatus::Pending->value],
                ])
                ->log(self::EVENT_REJECTED);

            return $application;
        });

        $application->notify(new PartnerApplicationRejected($reason, $application->organization_name, $application->contact_name));
    }
}

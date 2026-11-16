<?php

namespace App\Filament\Admin\Resources\Users\Support;

use App\Enums\AccountStatus;
use App\Models\User;
use App\Notifications\Admin\TeacherAccountApproved;
use App\Notifications\Admin\TeacherAccountRejected;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Account status decisions taken by administrators: approve or reject a pending account, suspend an
 * active one, reactivate a suspended or rejected one.
 *
 * Every decision needs User::canManageAccountOf() (contract §5.3: institution administrators decide on the members
 * of their own institution who are not administrators; only national administrators decide on national administrators,
 * partners and other institution-less accounts), through UserPolicy and checked again here.
 *
 * Every change is authorized again here (defence in depth behind the Filament actions), stores the
 * reason on the account, writes one audit entry (event, old → new status, reason) instead of the
 * generic "updated" entry, and decisions on pending accounts notify the member (database + mail), as
 * does reactivating a rejected account, which overturns the rejection the member was told about.
 */
class AccountStatusWorkflow
{
    public const string EVENT_APPROVED = 'approved';

    public const string EVENT_REJECTED = 'rejected';

    public const string EVENT_SUSPENDED = 'suspended';

    public const string EVENT_REACTIVATED = 'reactivated';

    /**
     * Pending, not deleted, and the actor holds Approve:User (UserPolicy::approve).
     */
    public static function canApprove(User $actor, User $member): bool
    {
        return $actor->canManageAccountOf($member) && $actor->can('approve', $member);
    }

    /**
     * Rejecting is the other outcome of the same decision as approving.
     */
    public static function canReject(User $actor, User $member): bool
    {
        return static::canApprove($actor, $member);
    }

    /**
     * Active accounts only, never your own (you would lock yourself out).
     */
    public static function canSuspend(User $actor, User $member): bool
    {
        return $member->status === AccountStatus::Active
            && ! $member->trashed()
            && ! $actor->is($member)
            && $actor->canManageAccountOf($member)
            && $actor->can('update', $member);
    }

    /**
     * Suspended or rejected accounts can be given access again. Reactivating a rejected account approves
     * the request after all, so it also needs the approval permission (Approve:User).
     */
    public static function canReactivate(User $actor, User $member): bool
    {
        return ! $member->trashed()
            && $actor->canManageAccountOf($member)
            && $actor->can('update', $member)
            && match ($member->status) {
                AccountStatus::Suspended => true,
                AccountStatus::Rejected => $actor->checkPermissionTo('Approve:User'),
                default => false,
            };
    }

    public function approve(User $member, User $actor): void
    {
        abort_unless(static::canApprove($actor, $member), 403);

        $this->transition($member, $actor, self::EVENT_APPROVED, null, fn () => $member->approve($actor));

        $member->notify(new TeacherAccountApproved);
    }

    public function reject(User $member, User $actor, string $reason): void
    {
        abort_unless(static::canReject($actor, $member), 403);

        $this->transition($member, $actor, self::EVENT_REJECTED, $reason, fn () => $member->changeStatus(AccountStatus::Rejected, $reason));

        $member->notify(new TeacherAccountRejected($reason));
    }

    public function suspend(User $member, User $actor, string $reason): void
    {
        abort_unless(static::canSuspend($actor, $member), 403);

        $this->transition($member, $actor, self::EVENT_SUSPENDED, $reason, fn () => $member->changeStatus(AccountStatus::Suspended, $reason));
    }

    /**
     * The optional note is kept in the audit trail only; the account's status reason is cleared. A rejected
     * account is approved on the way (approval date and approver recorded), and its owner, who was told of
     * the rejection, receives the approval notification.
     */
    public function reactivate(User $member, User $actor, ?string $note = null): void
    {
        abort_unless(static::canReactivate($actor, $member), 403);

        $wasRejected = $member->status === AccountStatus::Rejected;

        $this->transition($member, $actor, self::EVENT_REACTIVATED, $note, function () use ($member, $actor, $wasRejected): void {
            if ($wasRejected) {
                $member->approve($actor);

                return;
            }

            $member->changeStatus(AccountStatus::Active);
        });

        if ($wasRejected) {
            $member->notify(new TeacherAccountApproved);
        }
    }

    /**
     * @param  Closure(): void  $change
     */
    protected function transition(User $member, User $actor, string $event, ?string $reason, Closure $change): void
    {
        DB::transaction(function () use ($member, $actor, $event, $reason, $change): void {
            $previousStatus = $member->status;

            activity()->withoutLogging($change);

            activity()
                ->performedOn($member)
                ->causedBy($actor)
                ->event($event)
                ->withChanges([
                    'attributes' => ['status' => $member->status->value],
                    'old' => ['status' => $previousStatus->value],
                ])
                ->withProperties(array_filter(['reason' => $reason], filled(...)))
                ->log($event);
        });
    }
}

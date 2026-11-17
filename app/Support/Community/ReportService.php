<?php

namespace App\Support\Community;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Enums\SpaceMemberStatus;
use App\Enums\SpaceRole;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Notifications\Community\ContentAutoHidden;
use App\Settings\CommunitySettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Reports and their resolution (Phase 4 contract §6, §10, ADR P4-H). Owner: p4-moderation.
 *
 * A member reports a post or a comment they can see and did not write, once per target, within the `reports` rate
 * limit. When the open reports of a visible target reach `CommunitySettings::autoHideThreshold()`, the target is hidden
 * automatically (`hidden_by` null), the event `auto_hidden` is audited and the space's owner and moderators receive
 * ContentAutoHidden. Dismissing or actioning resolves every open report of a target at once and is audited on it.
 */
final class ReportService
{
    public const string EVENT_AUTO_HIDDEN = 'auto_hidden';

    public const string EVENT_DISMISSED = 'reports_dismissed';

    public const string EVENT_ACTIONED = 'reports_actioned';

    public function __construct(private readonly CommunityRateLimits $limits) {}

    /**
     * @throws CommunityException when the member already reported the target or reports too often
     */
    public function report(User $reporter, Post|Comment $target, ReportReason $reason, ?string $details = null): ContentReport
    {
        Gate::forUser($reporter)->authorize('report', $target);

        if (ContentReport::withoutInstitutionScope()->forTarget($target)->where('user_id', $reporter->getKey())->exists()) {
            throw CommunityException::because('already_reported');
        }

        $this->limits->hit('reports', $reporter);

        $details = $details === null ? '' : Str::limit(trim($details), 500, '');

        try {
            return DB::transaction(function () use ($reporter, $target, $reason, $details): ContentReport {
                $report = ContentReport::query()->create([
                    'institution_id' => $target->institution_id,
                    'reportable_type' => $target->getMorphClass(),
                    'reportable_id' => $target->getKey(),
                    'user_id' => $reporter->getKey(),
                    'reason' => $reason,
                    'details' => $details === '' ? null : $details,
                    'status' => ReportStatus::Open,
                ]);

                $this->hideAutomaticallyIfNeeded($target);

                return $report;
            });
        } catch (UniqueConstraintViolationException) {
            throw CommunityException::because('already_reported');
        }
    }

    /**
     * Closes the target's open reports without action (the content is acceptable). Returns how many were closed.
     */
    public function dismiss(User $actor, Post|Comment $target, ?string $note = null): int
    {
        return $this->resolve($actor, $target, ReportStatus::Dismissed, self::EVENT_DISMISSED, $note);
    }

    /**
     * Closes the target's open reports as handled (hidden, removed or author banned). Returns how many were closed.
     */
    public function markActioned(User $actor, Post|Comment $target, ?string $note = null): int
    {
        return $this->resolve($actor, $target, ReportStatus::Actioned, self::EVENT_ACTIONED, $note);
    }

    public function openCount(Post|Comment $target): int
    {
        return ContentReport::withoutInstitutionScope()->forTarget($target)->open()->count();
    }

    /**
     * Resolving reports is a moderation power: the space's owner and moderators, or administrators holding
     * `Moderate:Post` in the target's institution (the `hide` ability).
     */
    private function resolve(User $actor, Post|Comment $target, ReportStatus $status, string $event, ?string $note): int
    {
        Gate::forUser($actor)->authorize('hide', $target);

        $note = $note === null ? '' : Str::limit(trim($note), 500, '');

        return DB::transaction(function () use ($actor, $target, $status, $event, $note): int {
            $count = ContentReport::withoutInstitutionScope()->forTarget($target)->open()->update([
                'status' => $status->value,
                'resolved_by' => $actor->getKey(),
                'resolved_at' => now(),
                'resolution_note' => $note === '' ? null : $note,
            ]);

            if ($count > 0) {
                activity()
                    ->performedOn($target)
                    ->causedBy($actor)
                    ->event($event)
                    ->withProperties(array_filter(['count' => $count, 'note' => $note], fn (mixed $value): bool => $value !== ''))
                    ->log($event);
            }

            return $count;
        });
    }

    /**
     * Hides a visible target once its open reports reach the threshold (ADR P4-H), in the reporter's transaction.
     */
    private function hideAutomaticallyIfNeeded(Post|Comment $target): void
    {
        $fresh = $target->newQueryWithoutScopes()->whereKey($target->getKey())->lockForUpdate()->first();

        if (! $fresh instanceof Model || $fresh->getAttribute('hidden_at') !== null || $fresh->getAttribute('deleted_at') !== null) {
            return;
        }

        if ($this->openCount($target) < CommunitySettings::autoHideThreshold()) {
            return;
        }

        $target->forceFill(['hidden_at' => now(), 'hidden_by' => null])->save();

        activity()
            ->performedOn($target)
            ->causedByAnonymous()
            ->event(self::EVENT_AUTO_HIDDEN)
            ->withProperties(['open_reports' => $this->openCount($target)])
            ->log(self::EVENT_AUTO_HIDDEN);

        $space = $this->spaceOf($target);

        if ($space === null) {
            return;
        }

        $moderators = User::query()
            ->whereIn('id', SpaceMember::query()
                ->where('space_id', $space->getKey())
                ->where('status', SpaceMemberStatus::Active->value)
                ->whereIn('role', [SpaceRole::Owner->value, SpaceRole::Moderator->value])
                ->select('user_id'))
            ->get();

        if ($moderators->isNotEmpty()) {
            Notification::send($moderators, new ContentAutoHidden($target));
        }
    }

    private function spaceOf(Post|Comment $target): ?Space
    {
        $post = $target instanceof Comment ? $target->post : $target;

        return $post?->space;
    }
}

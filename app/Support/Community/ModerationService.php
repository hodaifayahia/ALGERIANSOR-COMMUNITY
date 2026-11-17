<?php

namespace App\Support\Community;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Hiding, unhiding, removing and restoring content (Phase 4 contract §6, §10, ADR P4-H). Owner: p4-moderation.
 *
 * Hide and remove are moderation powers (`hide`: the space's owner and moderators, or administrators holding
 * `Moderate:Post` in the target's institution); they record the moderator in `hidden_by` and mark the target's open
 * reports `actioned`. Unhiding an automatic hide (`hidden_by` null) dismisses its open reports. Restoring a removed
 * item is for administrators (`restore`). Every event is audited on the post or comment (`activity()`).
 */
final class ModerationService
{
    public const string EVENT_HIDDEN = 'hidden';

    public const string EVENT_UNHIDDEN = 'unhidden';

    public const string EVENT_REMOVED = 'removed';

    public const string EVENT_RESTORED = 'restored';

    public function __construct(private readonly ReportService $reports) {}

    public function hide(User $actor, Post|Comment $target, ?string $note = null): void
    {
        Gate::forUser($actor)->authorize('hide', $target);

        DB::transaction(function () use ($actor, $target, $note): void {
            $target->forceFill([
                'hidden_at' => $target->hidden_at ?? now(),
                'hidden_by' => $actor->getKey(),
            ])->save();

            $this->log($target, $actor, self::EVENT_HIDDEN, $note);
            $this->reports->markActioned($actor, $target, $note);
        });
    }

    public function unhide(User $actor, Post|Comment $target): void
    {
        Gate::forUser($actor)->authorize('unhide', $target);

        if ($target->hidden_at === null) {
            return;
        }

        DB::transaction(function () use ($actor, $target): void {
            $wasAutomatic = $target->hidden_by === null;

            $target->forceFill(['hidden_at' => null, 'hidden_by' => null])->save();

            $this->log($target, $actor, self::EVENT_UNHIDDEN);

            if ($wasAutomatic) {
                $this->reports->dismiss($actor, $target);
            }
        });
    }

    /**
     * Soft delete by a moderator or an administrator.
     */
    public function remove(User $actor, Post|Comment $target, ?string $note = null): void
    {
        Gate::forUser($actor)->authorize('hide', $target);

        DB::transaction(function () use ($actor, $target, $note): void {
            $this->reports->markActioned($actor, $target, $note);

            $target->delete();

            $this->log($target, $actor, self::EVENT_REMOVED, $note);
        });
    }

    public function restore(User $actor, Post|Comment $target): void
    {
        Gate::forUser($actor)->authorize('restore', $target);

        if (! $target->trashed()) {
            return;
        }

        DB::transaction(function () use ($actor, $target): void {
            $target->restore();

            $this->log($target, $actor, self::EVENT_RESTORED);
        });
    }

    private function log(Post|Comment $target, User $actor, string $event, ?string $note = null): void
    {
        $note = $note === null ? '' : Str::limit(trim($note), 500, '');

        activity()
            ->performedOn($target)
            ->causedBy($actor)
            ->event($event)
            ->withProperties($note === '' ? [] : ['note' => $note])
            ->log($event);
    }
}

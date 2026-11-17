<?php

namespace App\Support\Community;

use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\Community\MentionedInContent;
use Illuminate\Support\Facades\Gate;

/**
 * Notifies the members mentioned in a post or a comment (Phase 4 contract §9, ADR P4-E): only ids newly mentioned
 * (not in $previousIds, the ids of the previous version on edit), never the actor, and only members who can view the
 * content. Returns the notified user ids so callers skip lower-precedence notifications for them.
 */
final class MentionNotifier
{
    public function __construct(private readonly MentionParser $mentions) {}

    /**
     * @param  list<int>  $previousIds
     * @return list<int>
     */
    public function notify(Post|Comment $content, User $actor, array $previousIds = []): array
    {
        $uuids = $this->mentions->extractIds((string) $content->body);

        if ($uuids === []) {
            return [];
        }

        $recipients = User::withoutInstitutionScope()
            ->with('roles')
            ->active()
            ->where('institution_id', $content->institution_id)
            ->whereIn('uuid', $uuids)
            ->whereKeyNot($actor->getKey())
            ->when($previousIds !== [], fn ($query) => $query->whereNotIn('id', $previousIds))
            ->get();

        $notified = [];

        foreach ($recipients as $recipient) {
            if (! Gate::forUser($recipient)->allows('view', $content)) {
                continue;
            }

            $recipient->notify(new MentionedInContent($content, $actor));
            $notified[] = (int) $recipient->getKey();
        }

        return $notified;
    }

    /**
     * Ids of the users mentioned in a stored body (to pass as $previousIds before an edit).
     *
     * @return list<int>
     */
    public function mentionedUserIds(Post|Comment $content): array
    {
        $uuids = $this->mentions->extractIds((string) $content->body);

        if ($uuids === []) {
            return [];
        }

        return User::withoutInstitutionScope()
            ->whereIn('uuid', $uuids)
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->values()
            ->all();
    }
}

<?php

namespace App\Support\Community;

use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\SpaceMember;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;

/**
 * Community part of the Law 18-07 rights (Phase 4 contract §11, ADR P4-O): the account purge erases what the member
 * wrote and did, and the personal-data export lists it. Both run unrestricted (called by PurgeDeletedAccount and
 * ExportPersonalData inside CurrentInstitution::runUnrestricted()).
 */
final class CommunityEraser
{
    public function __construct(private readonly ContentSanitizer $sanitizer) {}

    /**
     * Force-deletes the member's posts (their attachments with them) and comments, the reports about them and those
     * the member filed, reactions, votes, bookmarks and memberships. Spaces the member owned stay (`created_by` is
     * nulled by its foreign key) until an administrator assigns a new owner.
     */
    public function eraseMember(User $user): void
    {
        $userId = (int) $user->getKey();
        $postMorph = (new Post)->getMorphClass();
        $commentMorph = (new Comment)->getMorphClass();

        $posts = Post::withoutInstitutionScope()->withTrashed()->where('user_id', $userId)->get();
        $postIds = $posts->modelKeys();

        $commentIds = Comment::withoutInstitutionScope()->withTrashed()
            ->where(fn ($query) => $query->where('user_id', $userId)->orWhereIn('post_id', $postIds))
            ->pluck('id')
            ->all();

        // Replies of other members to the member's comments go with them (2-level threads, cascading foreign key).
        $commentIds = array_values(array_unique([
            ...$commentIds,
            ...Comment::withoutInstitutionScope()->withTrashed()->whereIn('parent_id', $commentIds)->pluck('id')->all(),
        ]));

        // Files cannot be rolled back: attachments go first.
        $posts->each(fn (Post $post) => $post->deleteAllMedia());

        DB::transaction(function () use ($userId, $postIds, $commentIds, $postMorph, $commentMorph): void {
            ContentReport::withoutInstitutionScope()
                ->where(fn ($query) => $query
                    ->where('user_id', $userId)
                    ->orWhere(fn ($query) => $query->where('reportable_type', $postMorph)->whereIn('reportable_id', $postIds))
                    ->orWhere(fn ($query) => $query->where('reportable_type', $commentMorph)->whereIn('reportable_id', $commentIds)))
                ->delete();

            Reaction::query()
                ->where(fn ($query) => $query
                    ->where('user_id', $userId)
                    ->orWhere(fn ($query) => $query->where('reactable_type', $postMorph)->whereIn('reactable_id', $postIds))
                    ->orWhere(fn ($query) => $query->where('reactable_type', $commentMorph)->whereIn('reactable_id', $commentIds)))
                ->delete();

            DB::table('poll_votes')->where('user_id', $userId)->delete();
            DB::table('bookmarks')->where('user_id', $userId)->delete();

            Comment::withoutInstitutionScope()->withTrashed()->whereIn('id', $commentIds)->whereNotNull('parent_id')->forceDelete();
            Comment::withoutInstitutionScope()->withTrashed()->whereIn('id', $commentIds)->forceDelete();
            Post::withoutInstitutionScope()->withTrashed()->whereIn('id', $postIds)->forceDelete();

            SpaceMember::query()->where('user_id', $userId)->delete();
            SpaceMember::query()->where('invited_by', $userId)->update(['invited_by' => null]);
        });

        app(CommunityAccess::class)->forget();
    }

    /**
     * The member's community data for the personal-data export (`community` key).
     *
     * @return array{memberships: list<array<string, mixed>>, posts: list<array<string, mixed>>, comments: list<array<string, mixed>>, reactions_count: int, bookmarks_count: int, reports_filed: list<array<string, mixed>>}
     */
    public function exportMember(User $user): array
    {
        $userId = (int) $user->getKey();

        $memberships = SpaceMember::query()
            ->with(['space' => fn ($query) => $query->withoutGlobalScopes()])
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get()
            ->map(fn (SpaceMember $membership): array => [
                'space' => $membership->space?->name,
                'role' => $membership->role->value,
                'status' => $membership->status->value,
                'club_office' => $membership->club_office?->value,
                'joined_at' => $this->date($membership->joined_at),
            ])
            ->values()
            ->all();

        $posts = Post::withoutInstitutionScope()
            ->with(['space' => fn ($query) => $query->withoutGlobalScopes()])
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get()
            ->map(fn (Post $post): array => [
                'uuid' => $post->uuid,
                'space' => $post->space?->name,
                'type' => $post->type->value,
                'title' => $post->title,
                'body' => $this->sanitizer->toPlainText((string) $post->body),
                'link_url' => $post->link_url,
                'created_at' => $this->date($post->created_at),
            ])
            ->values()
            ->all();

        $comments = Comment::withoutInstitutionScope()
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get()
            ->map(fn (Comment $comment): array => [
                'body' => $this->sanitizer->toPlainText($comment->body),
                'created_at' => $this->date($comment->created_at),
            ])
            ->values()
            ->all();

        $reports = ContentReport::withoutInstitutionScope()
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get()
            ->map(fn (ContentReport $report): array => [
                'reason' => $report->reason->value,
                'status' => $report->status->value,
                'created_at' => $this->date($report->created_at),
            ])
            ->values()
            ->all();

        return [
            'memberships' => $memberships,
            'posts' => $posts,
            'comments' => $comments,
            'reactions_count' => Reaction::query()->where('user_id', $userId)->count(),
            'bookmarks_count' => DB::table('bookmarks')->where('user_id', $userId)->count(),
            'reports_filed' => $reports,
        ];
    }

    private function date(?DateTimeInterface $value): ?string
    {
        return $value?->format(DATE_ATOM);
    }
}

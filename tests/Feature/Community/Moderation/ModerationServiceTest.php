<?php

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Support\Community\ModerationService;
use App\Support\Community\ReportService;
use Illuminate\Auth\Access\AuthorizationException;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * Inline moderation (Phase 4 contract §6, §10, ADR P4-H): hide, unhide, remove and restore, the resolution of open
 * reports they imply, their audit entries and who may use them.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    $this->moderation = app(ModerationService::class);
    $this->reports = app(ReportService::class);
});

/**
 * @return list<string>
 */
function moderationEventsOf(Post|Comment $target): array
{
    return Activity::withoutGlobalScopes()
        ->where('subject_type', $target->getMorphClass())
        ->where('subject_id', $target->getKey())
        ->orderBy('id')
        ->pluck('event')
        ->all();
}

it('hides content for a space moderator and actions its open reports', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $this->reports->report($world->outsider['a'], $post, ReportReason::Spam);

    $this->moderation->hide($world->moderator['a'], $post, 'مخالف لقواعد الفضاء');

    $post->refresh();
    $report = ContentReport::withoutInstitutionScope()->forTarget($post)->first();

    expect($post->hidden_at)->not->toBeNull()
        ->and($post->hidden_by)->toBe($world->moderator['a']->id)
        ->and($report->status)->toBe(ReportStatus::Actioned)
        ->and($report->resolution_note)->toBe('مخالف لقواعد الفضاء')
        ->and(moderationEventsOf($post))->toBe(['hidden', 'reports_actioned'])
        ->and($world->outsider['a']->can('view', $post))->toBeFalse()
        ->and($world->student['a']->can('view', $post))->toBeTrue()
        ->and($world->owner['a']->can('view', $post))->toBeTrue();
});

it('dismisses the open reports when an automatic hide is undone, but not after a manual hide', function (): void {
    $world = $this->world;
    $auto = $world->posts['a']['question'];
    $this->reports->report($world->outsider['a'], $auto, ReportReason::Spam);
    $auto->forceFill(['hidden_at' => now(), 'hidden_by' => null])->save();

    $this->moderation->unhide($world->owner['a'], $auto);

    expect($auto->fresh()->hidden_at)->toBeNull()
        ->and($this->reports->openCount($auto))->toBe(0)
        ->and(ContentReport::withoutInstitutionScope()->forTarget($auto)->first()->status)->toBe(ReportStatus::Dismissed)
        ->and(moderationEventsOf($auto))->toBe(['unhidden', 'reports_dismissed']);

    $manual = $world->comments['a']['question'];
    $this->moderation->hide($world->moderator['a'], $manual);
    $this->reports->report($world->owner['a'], $manual, ReportReason::Spam);

    $this->moderation->unhide($world->moderator['a'], $manual);

    expect($manual->fresh()->hidden_at)->toBeNull()
        ->and($this->reports->openCount($manual))->toBe(1)
        ->and(moderationEventsOf($manual))->toBe(['hidden', 'unhidden']);
});

it('removes content as a soft delete and lets only administrators restore it', function (): void {
    $world = $this->world;
    $comment = $world->comments['a']['reflection'];
    $this->reports->report($world->outsider['a'], $comment, ReportReason::Harassment);

    $this->moderation->remove($world->moderator['a'], $comment);

    expect(Comment::withoutInstitutionScope()->withTrashed()->find($comment->id)->trashed())->toBeTrue()
        ->and(ContentReport::withoutInstitutionScope()->forTarget($comment)->first()->status)->toBe(ReportStatus::Actioned);

    $trashed = Comment::withoutInstitutionScope()->withTrashed()->find($comment->id);

    expect(fn () => $this->moderation->restore($world->moderator['a'], $trashed))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->moderation->restore($world->admin['b'], $trashed))->toThrow(AuthorizationException::class);

    $this->moderation->restore($world->admin['a'], $trashed);

    expect(Comment::withoutInstitutionScope()->find($comment->id))->not->toBeNull()
        ->and(moderationEventsOf($comment))->toBe(['reports_actioned', 'removed', 'restored']);
});

it('refuses moderation to members, moderators of other spaces and other institutions', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    foreach ([$world->student['a'], $world->outsider['a'], $world->muted['a'], $world->owner['b'], $world->admin['b'], $world->partner] as $user) {
        expect(fn () => $this->moderation->hide($user, $post))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->moderation->remove($user, $post))->toThrow(AuthorizationException::class);
    }

    expect(fn () => $this->moderation->unhide($world->student['a'], $world->posts['a']['hidden']))->toThrow(AuthorizationException::class)
        ->and($post->fresh()->hidden_at)->toBeNull()
        ->and(moderationEventsOf($post))->toBe([]);
});

it('lets institution and national administrators moderate in the queue', function (): void {
    $world = $this->world;

    $this->moderation->hide($world->admin['a'], $world->posts['a']['resource']);
    $this->moderation->remove($world->national, $world->posts['b']['resource']);

    expect($world->posts['a']['resource']->fresh()->hidden_by)->toBe($world->admin['a']->id)
        ->and(Post::withoutInstitutionScope()->find($world->posts['b']['resource']->id))->toBeNull();
});

<?php

use App\Models\Comment;
use App\Models\Post;
use App\Support\Community\CommentService;
use App\Support\Community\CommunityException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * CommentService (Phase 4 contract §6, ADR P4-J): two-level threading, edit and delete, best answers, and the
 * refusals for closed, hidden, muted, banned and cross-institution cases.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CommunityWorld::create();
    $this->comments = app(CommentService::class);
});

it('creates a sanitised top-level comment in the institution of its post', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    $comment = $this->comments->create($world->student['a'], $post, '<p>رأي <script>alert(1)</script><strong>مهمّ</strong></p>');

    expect($comment->exists)->toBeTrue()
        ->and($comment->parent_id)->toBeNull()
        ->and($comment->institution_id)->toBe($world->a->id)
        ->and($comment->body)->toContain('<strong>مهمّ</strong>')
        ->and($comment->body)->not->toContain('script')
        ->and($comment->edited_at)->toBeNull();
});

it('attaches a reply to a reply to its top-level comment', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $top = $world->comments['a']['discussion'];
    $reply = Comment::query()->where('parent_id', $top->id)->firstOrFail();

    $nested = $this->comments->create($world->owner['a'], $post, '<p>ردّ على الردّ</p>', $reply);

    expect($nested->parent_id)->toBe($top->id)
        ->and($nested->post_id)->toBe($post->id);
});

it('refuses a parent that belongs to another post', function (): void {
    $world = $this->world;

    $this->comments->create($world->owner['a'], $world->posts['a']['discussion'], '<p>نص</p>', $world->comments['a']['question']);
})->throws(CommunityException::class);

it('refuses comments when comments are closed, the post is hidden or the member cannot post', function (string $case): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $user = $world->student['a'];

    match ($case) {
        'closed' => $post->forceFill(['comments_closed_at' => now()])->save(),
        'hidden' => $post->forceFill(['hidden_at' => now()])->save(),
        default => null,
    };

    $user = match ($case) {
        'muted' => $world->muted['a'],
        'banned' => $world->banned['a'],
        'outsider' => $world->outsider['a'],
        'other institution' => $world->student['b'],
        default => $user,
    };

    expect(fn () => $this->comments->create($user, $post->fresh(), '<p>تعليق</p>'))->toThrow(AuthorizationException::class)
        ->and(Comment::query()->withoutGlobalScopes()->where('post_id', $post->id)->where('body', '<p>تعليق</p>')->exists())->toBeFalse();
})->with(['closed', 'hidden', 'muted', 'banned', 'outsider', 'other institution']);

it('refuses a reply to a hidden comment', function (): void {
    $world = $this->world;
    $top = $world->comments['a']['discussion'];
    $top->forceFill(['hidden_at' => now()])->save();

    $this->comments->create($world->owner['a'], $world->posts['a']['discussion'], '<p>ردّ</p>', $top);
})->throws(AuthorizationException::class);

it('refuses empty and too long comments', function (string $html): void {
    config(['asr.community.comment_body_max' => 20]);

    $this->comments->create($this->world->student['a'], $this->world->posts['a']['discussion'], $html);
})->with([
    'empty' => '<p>  </p>',
    'markup only' => '<p><script>x</script></p>',
    'too long' => '<p>'.str_repeat('ب', 21).'</p>',
])->throws(ValidationException::class);

it('throttles comments per member', function (): void {
    config(['asr.community.limits.comments_per_hour' => 1]);
    $world = $this->world;

    $this->comments->create($world->student['a'], $world->posts['a']['discussion'], '<p>الأول</p>');

    expect(fn () => $this->comments->create($world->student['a'], $world->posts['a']['discussion'], '<p>الثاني</p>'))
        ->toThrow(CommunityException::class, __('community.errors.rate_limited'));
});

it('lets authors edit their own visible comments and marks them edited', function (): void {
    $world = $this->world;
    $comment = $world->comments['a']['discussion'];

    $updated = $this->comments->update($world->moderator['a'], $comment, '<p>نص معدّل</p>');

    expect($updated->body)->toBe('<p>نص معدّل</p>')
        ->and($updated->edited_at)->not->toBeNull();

    expect(fn () => $this->comments->update($world->owner['a'], $comment->fresh(), '<p>ليس لي</p>'))->toThrow(AuthorizationException::class);

    $comment->forceFill(['hidden_at' => now()])->save();

    expect(fn () => $this->comments->update($world->moderator['a'], $comment->fresh(), '<p>مخفي</p>'))->toThrow(AuthorizationException::class);
});

it('deletes a comment with its replies for its author or a moderator, and only them', function (): void {
    $world = $this->world;
    $top = $world->comments['a']['discussion'];
    $replyIds = Comment::query()->where('parent_id', $top->id)->pluck('id');

    expect(fn () => $this->comments->delete($world->outsider['a'], $top))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->comments->delete($world->student['b'], $top))->toThrow(AuthorizationException::class);

    $this->comments->delete($world->owner['a'], $top);

    expect($top->fresh()->trashed())->toBeTrue()
        ->and(Comment::query()->whereIn('id', $replyIds)->count())->toBe(0)
        ->and(Comment::withTrashed()->whereIn('id', $replyIds)->count())->toBe($replyIds->count());

    $own = $world->comments['a']['question'];
    $this->comments->delete($world->moderator['a'], $own);

    expect($own->fresh()->trashed())->toBeTrue();
});

it('lets the question author choose one best answer and replace it', function (): void {
    $world = $this->world;
    $question = $world->posts['a']['question'];
    $first = $world->comments['a']['question'];
    $second = Comment::factory()->create(['post_id' => $question->id, 'user_id' => $world->owner['a']->id]);

    $this->comments->markBestAnswer($world->student['a'], $first);

    expect($first->fresh()->isBestAnswer())->toBeTrue();

    $this->comments->markBestAnswer($world->student['a'], $second->fresh());

    expect($first->fresh()->isBestAnswer())->toBeFalse()
        ->and($second->fresh()->isBestAnswer())->toBeTrue()
        ->and($question->bestAnswer()->pluck('id')->all())->toBe([$second->id]);

    $this->comments->clearBestAnswer($world->student['a'], $question);

    expect($question->bestAnswer()->exists())->toBeFalse();
});

it('lets the space moderators choose the best answer too', function (): void {
    $world = $this->world;
    $comment = $world->comments['a']['question'];

    $this->comments->markBestAnswer($world->owner['a'], $comment);

    expect($comment->fresh()->isBestAnswer())->toBeTrue();
});

it('refuses best answers to other members, replies, hidden comments and other post types', function (): void {
    $world = $this->world;
    $question = $world->comments['a']['question'];
    $reply = Comment::query()->where('parent_id', $question->id)->firstOrFail();

    expect(fn () => $this->comments->markBestAnswer($world->outsider['a'], $question))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->comments->markBestAnswer($world->student['b'], $question))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->comments->markBestAnswer($world->student['a'], $reply))->toThrow(CommunityException::class)
        ->and(fn () => $this->comments->markBestAnswer($world->owner['a'], $world->comments['a']['discussion']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->comments->clearBestAnswer($world->outsider['a'], $world->posts['a']['question']))->toThrow(AuthorizationException::class);

    $question->forceFill(['hidden_at' => now()])->save();

    expect(fn () => $this->comments->markBestAnswer($world->student['a'], $question->fresh()))->toThrow(CommunityException::class)
        ->and(Comment::query()->whereNotNull('best_answer_at')->exists())->toBeFalse();
});

it('clears the best answer when that comment is deleted', function (): void {
    $world = $this->world;
    $comment = $world->comments['a']['question'];
    $this->comments->markBestAnswer($world->student['a'], $comment);

    $this->comments->delete($world->moderator['a'], $comment->fresh());

    expect(Post::query()->findOrFail($world->posts['a']['question']->id)->bestAnswer()->exists())->toBeFalse();
});

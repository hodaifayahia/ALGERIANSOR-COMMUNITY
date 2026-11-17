<?php

use App\Models\Comment;
use App\Models\User;
use App\Notifications\Community\BestAnswerChosen;
use App\Notifications\Community\MentionedInContent;
use App\Notifications\Community\NewCommentOnPost;
use App\Notifications\Community\NewReplyToComment;
use App\Support\Community\CommentService;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * Comment notifications (Phase 4 contract §9, ADR P4-E): one per recipient with the precedence
 * mention > reply to your comment > comment on your post, never the actor, edits notify only new mentions, and the
 * database payload carries the actor UUID and a link to the comment's anchor.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    $this->comments = app(CommentService::class);
});

function commentMentionOf(User $user): string
{
    return '<span data-type="mention" data-id="'.$user->uuid.'" data-label="x" data-char="@">@x</span>';
}

it('notifies the post author of a new comment, never the actor', function (): void {
    Notification::fake();
    $world = $this->world;
    $post = $world->posts['a']['question'];

    $this->comments->create($world->owner['a'], $post, '<p>إجابة</p>');
    $this->comments->create($world->student['a'], $post, '<p>شكرًا</p>');

    Notification::assertSentToTimes($world->student['a'], NewCommentOnPost::class, 1);
    Notification::assertNotSentTo($world->owner['a'], NewCommentOnPost::class);
    Notification::assertNothingSentTo($world->moderator['a']);
});

it('notifies the author of the comment replied to and the post author once each', function (): void {
    Notification::fake();
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $parent = $world->comments['a']['question'];

    $this->comments->create($world->owner['a'], $post, '<p>ردّ</p>', $parent);

    Notification::assertSentTo($world->moderator['a'], NewReplyToComment::class);
    Notification::assertNotSentTo($world->moderator['a'], NewCommentOnPost::class);
    Notification::assertSentTo($world->student['a'], NewCommentOnPost::class);
    Notification::assertNotSentTo($world->student['a'], NewReplyToComment::class);
});

it('sends only the reply notification when the post author wrote the comment replied to', function (): void {
    Notification::fake();
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $parent = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $world->student['a']->id]);

    $this->comments->create($world->moderator['a'], $post, '<p>ردّ</p>', $parent);

    Notification::assertSentToTimes($world->student['a'], NewReplyToComment::class, 1);
    Notification::assertNotSentTo($world->student['a'], NewCommentOnPost::class);
});

it('gives mentions precedence over replies and comments', function (): void {
    Notification::fake();
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $parent = $world->comments['a']['question'];

    $this->comments->create(
        $world->owner['a'],
        $post,
        '<p>'.commentMentionOf($world->moderator['a']).' و'.commentMentionOf($world->student['a']).'</p>',
        $parent,
    );

    Notification::assertSentToTimes($world->moderator['a'], MentionedInContent::class, 1);
    Notification::assertSentToTimes($world->student['a'], MentionedInContent::class, 1);
    Notification::assertNotSentTo($world->moderator['a'], NewReplyToComment::class);
    Notification::assertNotSentTo($world->student['a'], NewCommentOnPost::class);
});

it('mentions only members who can see the post', function (): void {
    Notification::fake();
    $world = $this->world;
    $post = $world->posts['a']['invite'];

    $comment = $this->comments->create(
        $world->moderator['a'],
        $post,
        '<p>'.commentMentionOf($world->owner['a']).commentMentionOf($world->outsider['a']).commentMentionOf($world->student['b']).'</p>',
    );

    Notification::assertSentTo($world->owner['a'], MentionedInContent::class);
    Notification::assertNotSentTo([$world->outsider['a'], $world->student['b']], MentionedInContent::class);
    expect($comment->body)->not->toContain($world->outsider['a']->uuid)
        ->and($comment->body)->not->toContain($world->student['b']->uuid);
});

it('notifies only newly added mentions when a comment is edited', function (): void {
    Notification::fake();
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $comment = $this->comments->create($world->moderator['a'], $post, '<p>'.commentMentionOf($world->owner['a']).'</p>');

    $this->comments->update($world->moderator['a'], $comment, '<p>'.commentMentionOf($world->owner['a']).' '.commentMentionOf($world->muted['a']).'</p>');

    Notification::assertSentToTimes($world->owner['a'], MentionedInContent::class, 1);
    Notification::assertSentToTimes($world->muted['a'], MentionedInContent::class, 1);
    Notification::assertSentToTimes($world->student['a'], NewCommentOnPost::class, 1);
});

it('notifies the author of the chosen best answer, unless they chose it themselves', function (): void {
    Notification::fake();
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $own = Comment::factory()->create(['post_id' => $post->id, 'user_id' => $world->student['a']->id]);

    $this->comments->markBestAnswer($world->student['a'], $world->comments['a']['question']);

    Notification::assertSentToTimes($world->moderator['a'], BestAnswerChosen::class, 1);

    $this->comments->markBestAnswer($world->student['a'], $own);
    $this->comments->markBestAnswer($world->student['a'], $own->fresh());

    Notification::assertNotSentTo($world->student['a'], BestAnswerChosen::class);
    Notification::assertSentTimes(BestAnswerChosen::class, 1);
});

it('stores Filament database notifications with the actor UUID and the comment anchor', function (string $class): void {
    $world = $this->world;
    $comment = $world->comments['a']['question'];
    $comment->forceFill(['best_answer_at' => now()])->save();

    $world->owner['a']->notify(new $class($comment, $world->student['a']));

    $notification = DatabaseNotification::query()->where('notifiable_id', $world->owner['a']->id)->sole();

    expect($notification->type)->toBe($class)
        ->and(data_get($notification->data, 'viewData.actor_uuid'))->toBe($world->student['a']->uuid)
        ->and(data_get($notification->data, 'viewData.target_uuid'))->toBe($comment->uuid)
        ->and(data_get($notification->data, 'title'))->toContain(e($world->student['a']->display_name))
        ->and(data_get($notification->data, 'actions.0.url'))
        ->toEndWith('/teacher/community/posts/'.$world->posts['a']['question']->uuid.'#comment-'.$comment->uuid);
})->with([NewCommentOnPost::class, NewReplyToComment::class, BestAnswerChosen::class]);

it('does not send a comment notification the recipient can no longer see', function (): void {
    $world = $this->world;
    $comment = $world->comments['a']['discussion'];

    $notification = new NewCommentOnPost($comment, $world->moderator['a']);

    expect($notification->shouldSend($world->student['a'], 'database'))->toBeTrue()
        ->and($notification->shouldSend($world->moderator['a'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->student['b'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->banned['a'], 'database'))->toBeFalse();

    $comment->forceFill(['hidden_at' => now()])->save();

    expect($notification->shouldSend($world->student['a'], 'database'))->toBeFalse()
        ->and((new BestAnswerChosen($world->comments['a']['question'], $world->student['a']))->shouldSend($world->moderator['a'], 'database'))->toBeFalse();
});

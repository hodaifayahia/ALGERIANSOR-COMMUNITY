<?php

use App\Filament\Student\Pages\Community\ViewPost as StudentViewPost;
use App\Filament\Teacher\Pages\Community\ViewPost as TeacherViewPost;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The post page (Phase 4 contract §8.1): the thread (best answer first, then chronological top-level comments with
 * their replies, anchors), the composer, reply / edit / delete / best-answer actions re-resolved by UUID, hidden
 * comments and isolation.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CommunityWorld::create();
});

function viewPostAs(User $user, string $postUuid, string $panel = 'student'): mixed
{
    Filament::setCurrentPanel($panel);
    actingAs($user);

    $page = $panel === 'teacher' ? TeacherViewPost::class : StudentViewPost::class;

    return Livewire::test($page, ['post' => Post::query()->where('uuid', $postUuid)->firstOrFail()]);
}

it('shows the best answer first, then top-level comments with their replies, with anchors', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $first = $world->comments['a']['question'];
    $reply = Comment::query()->where('parent_id', $first->id)->firstOrFail();
    $best = Comment::factory()->bestAnswer()->create([
        'post_id' => $post->id,
        'user_id' => $world->owner['a']->id,
        'body' => '<p>الإجابة المعتمدة</p>',
        'created_at' => now()->addMinute(),
    ]);
    $first->forceFill(['body' => '<p>التعليق الأول</p>'])->save();
    $reply->forceFill(['body' => '<p>الرد الأول</p>'])->save();

    actingAs($world->student['a']);

    get(StudentViewPost::getUrl(['post' => $post->uuid], panel: 'student'))
        ->assertOk()
        ->assertSee('id="comment-'.$best->uuid.'"', false)
        ->assertSee('id="comment-'.$first->uuid.'"', false)
        ->assertSeeInOrder(['الإجابة المعتمدة', 'التعليق الأول', 'الرد الأول'])
        ->assertSee(__('comments.best_answer'))
        ->assertSee(__('comments.count', ['count' => 3]));
});

it('posts a comment from the composer', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    viewPostAs($world->student['a'], $post->uuid)
        ->fillForm(['body' => '<p>تعليق من الصفحة</p>'], 'commentForm')
        ->call('addComment')
        ->assertHasNoErrors()
        ->assertNotified(__('comments.notifications_ui.created'))
        ->assertSee('تعليق من الصفحة');

    expect(Comment::query()->where('post_id', $post->id)->where('user_id', $world->student['a']->id)->whereNull('parent_id')->exists())->toBeTrue();
});

it('validates the composer', function (): void {
    $world = $this->world;

    viewPostAs($world->student['a'], $world->posts['a']['discussion']->uuid)
        ->fillForm(['body' => ''], 'commentForm')
        ->call('addComment')
        ->assertHasErrors(['commentData.body']);
});

it('hides the composer and explains why when the member cannot comment', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    actingAs($world->outsider['a']);
    get(StudentViewPost::getUrl(['post' => $post->uuid], panel: 'student'))
        ->assertOk()
        ->assertSee(__('community.errors.not_member'))
        ->assertDontSee(__('comments.actions.send'));

    actingAs($world->muted['a']);
    get(StudentViewPost::getUrl(['post' => $post->uuid], panel: 'student'))
        ->assertSee(__('community.errors.muted'));

    $post->forceFill(['comments_closed_at' => now()])->save();

    actingAs($world->student['a']);
    get(StudentViewPost::getUrl(['post' => $post->uuid], panel: 'student'))
        ->assertSee(__('community.errors.comments_closed'))
        ->assertDontSee(__('comments.actions.send'));

    viewPostAs($world->student['a'], $post->uuid)
        ->call('addComment')
        ->assertForbidden();
});

it('replies to a comment through the reply action', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $parent = $world->comments['a']['discussion'];

    viewPostAs($world->owner['a'], $post->uuid, 'teacher')
        ->callAction('reply', data: ['body' => '<p>ردّ المسؤول</p>'], arguments: ['comment' => $parent->uuid])
        ->assertHasNoActionErrors()
        ->assertNotified(__('comments.notifications_ui.replied'));

    expect(Comment::query()->where('parent_id', $parent->id)->where('user_id', $world->owner['a']->id)->exists())->toBeTrue();
});

it('lets authors edit and delete their comments and nobody else', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $comment = $world->comments['a']['discussion'];
    $arguments = ['comment' => $comment->uuid];

    viewPostAs($world->outsider['a'], $post->uuid)
        ->assertActionHidden('editComment', $arguments)
        ->assertActionHidden('deleteComment', $arguments);

    viewPostAs($world->moderator['a'], $post->uuid)
        ->callAction('editComment', data: ['body' => '<p>بعد التعديل</p>'], arguments: $arguments)
        ->assertNotified(__('comments.notifications_ui.updated'))
        ->assertSee(__('community.common.edited'));

    expect($comment->fresh()->body)->toBe('<p>بعد التعديل</p>');

    viewPostAs($world->moderator['a'], $post->uuid)
        ->callAction('deleteComment', arguments: $arguments)
        ->assertNotified(__('comments.notifications_ui.deleted'));

    expect($comment->fresh()->trashed())->toBeTrue();
});

it('lets the question author choose and clear the best answer', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['question'];
    $comment = $world->comments['a']['question'];
    $reply = Comment::query()->where('parent_id', $comment->id)->firstOrFail();

    viewPostAs($world->outsider['a'], $post->uuid)
        ->assertActionHidden('markBestAnswer', ['comment' => $comment->uuid]);

    viewPostAs($world->student['a'], $post->uuid)
        ->assertActionHidden('markBestAnswer', ['comment' => $reply->uuid])
        ->callAction('markBestAnswer', arguments: ['comment' => $comment->uuid])
        ->assertNotified(__('comments.notifications_ui.best_marked'));

    expect($comment->fresh()->isBestAnswer())->toBeTrue();

    viewPostAs($world->student['a'], $post->uuid)
        ->assertActionHidden('markBestAnswer', ['comment' => $comment->uuid])
        ->callAction('clearBestAnswer', arguments: ['comment' => $comment->uuid]);

    expect($comment->fresh()->isBestAnswer())->toBeFalse();

    viewPostAs($world->student['a'], $world->posts['a']['discussion']->uuid)
        ->assertActionHidden('markBestAnswer', ['comment' => $world->comments['a']['discussion']->uuid]);
});

it('shows hidden comments only to their author and the space moderators', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    $hidden = Comment::factory()->hidden()->create([
        'post_id' => $post->id,
        'user_id' => $world->muted['a']->id,
        'body' => '<p>تعليق مخفي</p>',
    ]);

    actingAs($world->student['a']);
    get(StudentViewPost::getUrl(['post' => $post->uuid], panel: 'student'))->assertDontSee('تعليق مخفي');

    actingAs($world->muted['a']);
    get(StudentViewPost::getUrl(['post' => $post->uuid], panel: 'student'))
        ->assertSee('تعليق مخفي')
        ->assertSee(__('comments.hidden_notice'));

    actingAs($world->owner['a']);
    get(TeacherViewPost::getUrl(['post' => $post->uuid], panel: 'teacher'))->assertSee('تعليق مخفي');

    viewPostAs($world->student['a'], $post->uuid)
        ->assertActionHidden('reply', ['comment' => $hidden->uuid]);
});

it('ignores forged comment UUIDs from other posts and institutions', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];

    viewPostAs($world->moderator['a'], $post->uuid)
        ->assertActionHidden('editComment', ['comment' => $world->comments['a']['question']->uuid])
        ->assertActionHidden('reply', ['comment' => $world->comments['b']['discussion']->uuid])
        ->assertActionHidden('deleteComment', ['comment' => 'not-a-uuid'])
        ->assertActionHidden('reply', []);

    actingAs($world->student['a']);
    get(StudentViewPost::getUrl(['post' => $world->posts['b']['discussion']->uuid], panel: 'student'))->assertNotFound();
    get(StudentViewPost::getUrl(['post' => $world->posts['a']['hidden']->uuid], panel: 'student'))->assertOk();

    actingAs($world->outsider['a']);
    get(StudentViewPost::getUrl(['post' => $world->posts['a']['hidden']->uuid], panel: 'student'))->assertNotFound();
});

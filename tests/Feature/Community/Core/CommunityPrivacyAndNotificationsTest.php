<?php

use App\Actions\Account\ExportPersonalData;
use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\ReactionType;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Notifications\Community\MentionedInContent;
use App\Support\Community\CommunityUrls;
use App\Support\Community\MentionNotifier;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * Mentions notifications, links to the member pages and the Law 18-07 rights (Phase 4 contract §9, §11).
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
});

function mentionOf(User $user): string
{
    return '<span data-type="mention" data-id="'.$user->uuid.'" data-label="x" data-char="@">@x</span>';
}

it('notifies newly mentioned members who can see the content, never the actor', function (): void {
    Notification::fake();
    $world = $this->world;

    $post = Post::factory()->create([
        'space_id' => $world->request['a']->id,
        'user_id' => $world->student['a']->id,
        'body' => '<p>'.mentionOf($world->moderator['a']).mentionOf($world->owner['a']).mentionOf($world->student['a'])
            .mentionOf($world->outsider['a']).mentionOf($world->student['b']).'</p>',
    ]);

    $notified = app(MentionNotifier::class)->notify($post, $world->student['a'], previousIds: [$world->owner['a']->id]);

    expect($notified)->toBe([$world->moderator['a']->id]);

    Notification::assertSentTo($world->moderator['a'], MentionedInContent::class);
    Notification::assertNotSentTo([$world->owner['a'], $world->student['a'], $world->outsider['a'], $world->student['b']], MentionedInContent::class);
    Notification::assertSentTimes(MentionedInContent::class, 1);
});

it('writes a Filament database notification with the actor UUID and a link to the post', function (): void {
    $world = $this->world;
    $comment = $world->comments['a']['question'];

    $world->owner['a']->notify(new MentionedInContent($comment, $world->moderator['a']));

    $notification = DatabaseNotification::query()->where('notifiable_id', $world->owner['a']->id)->firstOrFail();

    expect($notification->type)->toBe(MentionedInContent::class)
        ->and(data_get($notification->data, 'viewData.actor_uuid'))->toBe($world->moderator['a']->uuid)
        ->and(data_get($notification->data, 'viewData.target_uuid'))->toBe($comment->uuid)
        ->and(data_get($notification->data, 'title'))->toContain(e($world->moderator['a']->display_name))
        ->and(data_get($notification->data, 'actions.0.url'))->toEndWith('/teacher/community/posts/'.$world->posts['a']['question']->uuid.'#comment-'.$comment->uuid);
});

it('does not send a mention the recipient can no longer see', function (): void {
    $world = $this->world;
    $notification = new MentionedInContent($world->posts['a']['request'], $world->student['a']);

    expect($notification->shouldSend($world->moderator['a'], 'database'))->toBeTrue()
        ->and($notification->shouldSend($world->outsider['a'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->student['a'], 'database'))->toBeFalse();
});

it('links members to the community pages of their own panel', function (): void {
    $world = $this->world;
    $urls = app(CommunityUrls::class);
    $post = $world->posts['a']['discussion'];

    expect($urls->feed($world->student['a']))->toEndWith('/student/community')
        ->and($urls->spaces($world->owner['a']))->toEndWith('/teacher/community/spaces')
        ->and($urls->space($world->open['a'], $world->student['a']))->toEndWith('/student/community/spaces/'.$world->open['a']->uuid)
        ->and($urls->post($post, $world->owner['a']))->toEndWith('/teacher/community/posts/'.$post->uuid)
        ->and($urls->post($post, $world->owner['a'], $world->comments['a']['discussion']))->toEndWith('#comment-'.$world->comments['a']['discussion']->uuid)
        ->and($urls->feed($world->partner))->toBeNull()
        ->and($urls->post($post, $world->admin['a']))->toBeNull();
});

it('exports the member community data', function (): void {
    $world = $this->world;
    Reaction::factory()->on($world->posts['a']['reflection'])->ofType(ReactionType::Insightful)->create(['user_id' => $world->student['a']->id]);
    DB::table('bookmarks')->insert(['user_id' => $world->student['a']->id, 'post_id' => $world->posts['a']['reflection']->id, 'created_at' => now()]);
    ContentReport::factory()->against($world->posts['a']['reflection'], $world->student['a'])->create();

    $export = app(ExportPersonalData::class)->handle($world->student['a'])['community'];

    expect($export['memberships'])->toHaveCount(4)
        ->and($export['posts'])->toHaveCount(6)
        ->and($export['posts'][0])->toHaveKeys(['uuid', 'space', 'type', 'title', 'body', 'created_at'])
        ->and($export['posts'][0]['body'])->not->toContain('<p>')
        ->and($export['comments'])->toHaveCount(5)
        ->and($export['reactions_count'])->toBe(1)
        ->and($export['bookmarks_count'])->toBe(1)
        ->and($export['reports_filed'])->toHaveCount(1)
        ->and($export['reports_filed'][0]['reason'])->toBe('spam');
});

it('erases the member community content with the account', function (): void {
    $world = $this->world;
    $student = $world->student['a'];
    $postIds = Post::withoutInstitutionScope()->where('user_id', $student->id)->pluck('id')->all();
    $otherPost = $world->posts['a']['reflection'];

    Reaction::factory()->on($otherPost)->create(['user_id' => $student->id]);
    Reaction::factory()->on($world->posts['a']['discussion'])->create(['user_id' => $world->moderator['a']->id]);
    DB::table('bookmarks')->insert(['user_id' => $student->id, 'post_id' => $otherPost->id, 'created_at' => now()]);
    $option = $world->posts['a']['poll']->pollOptions()->firstOrFail();
    DB::table('poll_votes')->insert(['post_id' => $world->posts['a']['poll']->id, 'poll_option_id' => $option->id, 'user_id' => $student->id, 'created_at' => now()]);
    ContentReport::factory()->against($otherPost, $student)->create();
    ContentReport::factory()->against($world->posts['a']['discussion'], $world->outsider['a'])->create();
    $world->moderator['a']->notify(new MentionedInContent($world->posts['a']['discussion'], $student));
    $owned = Space::factory()->ownedBy($student)->create();

    $student->delete();
    app(PurgeDeletedAccount::class)->handle($student->fresh());

    CurrentInstitution::instance()->runUnrestricted(function () use ($student, $postIds, $otherPost, $owned, $world): void {
        expect(User::withTrashed()->find($student->id))->toBeNull()
            ->and(Post::withTrashed()->whereIn('id', $postIds)->exists())->toBeFalse()
            ->and(Comment::withTrashed()->where('user_id', $student->id)->exists())->toBeFalse()
            ->and(Reaction::query()->where('user_id', $student->id)->exists())->toBeFalse()
            ->and(Reaction::query()->where('reactable_type', (new Post)->getMorphClass())->whereIn('reactable_id', $postIds)->exists())->toBeFalse()
            ->and(DB::table('bookmarks')->where('user_id', $student->id)->exists())->toBeFalse()
            ->and(DB::table('poll_votes')->where('user_id', $student->id)->exists())->toBeFalse()
            ->and(ContentReport::query()->count())->toBe(0)
            ->and(SpaceMember::query()->where('user_id', $student->id)->exists())->toBeFalse()
            ->and(Space::query()->find($owned->id)?->created_by)->toBeNull()
            ->and(Post::query()->whereKey($otherPost->id)->exists())->toBeTrue()
            ->and(DatabaseNotification::query()->where('notifiable_id', $world->moderator['a']->id)->where('type', MentionedInContent::class)->exists())->toBeFalse();
    });
});

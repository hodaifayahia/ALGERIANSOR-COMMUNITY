<?php

use App\Enums\PostType;
use App\Models\Post;
use App\Notifications\Community\MentionedInContent;
use App\Settings\CommunitySettings;
use App\Support\Community\CommunityException;
use App\Support\Community\PostService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;

/*
 * PostService (Phase 4 contract §6, ADR P4-D, P4-E, P4-I, P4-M): each type and its rules, polls, pins, comment
 * toggles, edits and deletions.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    $this->posts = app(PostService::class);
});

it('creates a discussion with sanitised rich text in the institution of its space', function (): void {
    $world = $this->world;
    actingAs($world->student['a']);

    $post = $this->posts->create($world->student['a'], $world->open['a'], [
        'type' => 'discussion',
        'body' => '<p>مرحبا <script>alert(1)</script><a href="javascript:alert(1)">رابط</a></p>',
        'link_url' => 'https://example.org',
    ]);

    expect($post->type)->toBe(PostType::Discussion)
        ->and($post->institution_id)->toBe($world->a->id)
        ->and($post->body)->not->toContain('script')
        ->and($post->body)->not->toContain('javascript')
        ->and($post->link_url)->toBeNull();
});

it('applies the rules of each type', function (string $type, array $data, ?string $errorField): void {
    $world = $this->world;
    $author = $type === 'reflection' || $type === 'poll' ? $world->owner['a'] : $world->student['a'];
    actingAs($author);

    $create = fn () => $this->posts->create($author, $world->open['a'], ['type' => $type, ...$data]);

    if ($errorField === null) {
        expect($create())->toBeInstanceOf(Post::class);

        return;
    }

    try {
        $create();
        $this->fail('The post should have been refused.');
    } catch (ValidationException $exception) {
        expect($exception->errors())->toHaveKey($errorField);
    }
})->with([
    'discussion without body' => ['discussion', ['title' => 'عنوان'], 'body'],
    'question without title' => ['question', ['body' => '<p>سؤال؟</p>'], 'title'],
    'question' => ['question', ['title' => 'سؤال', 'body' => '<p>كيف؟</p>'], null],
    'reflection without body' => ['reflection', ['title' => 'تأمل'], 'body'],
    'resource with a javascript link' => ['resource', ['title' => 'مورد', 'link_url' => 'javascript:alert(1)'], 'link_url'],
    'resource with a link' => ['resource', ['title' => 'مورد', 'link_url' => 'https://example.org/guide'], null],
    'poll with one option' => ['poll', ['title' => 'استطلاع', 'poll_options' => ['نعم']], 'poll_options'],
    'poll with duplicate options' => ['poll', ['title' => 'استطلاع', 'poll_options' => ['نعم', ' نعم ']], 'poll_options'],
    'poll with a past deadline' => ['poll', ['title' => 'استطلاع', 'poll_options' => ['نعم', 'لا'], 'poll_closes_at' => '2020-01-01 10:00'], 'poll_closes_at'],
    'poll too far away' => ['poll', ['title' => 'استطلاع', 'poll_options' => ['نعم', 'لا'], 'poll_closes_at' => now()->addDays(120)->toDateTimeString()], 'poll_closes_at'],
    'title too long' => ['question', ['title' => str_repeat('أ', 161), 'body' => '<p>نص</p>'], 'title'],
]);

it('creates a poll with ordered options and its settings', function (): void {
    $world = $this->world;
    actingAs($world->owner['a']);

    $post = $this->posts->create($world->owner['a'], $world->open['a'], [
        'type' => 'poll',
        'title' => 'أي يوم يناسبكم؟',
        'poll_options' => ['السبت', 'الأحد', 'الاثنين'],
        'poll_allows_multiple' => true,
        'poll_closes_at' => now()->addDays(3)->toDateTimeString(),
    ]);

    expect($post->pollOptions()->pluck('label')->all())->toBe(['السبت', 'الأحد', 'الاثنين'])
        ->and($post->poll_allows_multiple)->toBeTrue()
        ->and($post->pollIsOpen())->toBeTrue();
});

it('keeps reflections for teachers and polls for teachers or the space moderators', function (): void {
    $world = $this->world;
    actingAs($world->student['a']);

    expect(fn () => $this->posts->create($world->student['a'], $world->open['a'], ['type' => 'reflection', 'title' => 'تأمل', 'body' => '<p>نص</p>']))
        ->toThrow(AuthorizationException::class)
        ->and(fn () => $this->posts->create($world->student['a'], $world->open['a'], ['type' => 'poll', 'title' => 'س', 'poll_options' => ['أ', 'ب']]))
        ->toThrow(AuthorizationException::class);

    actingAs($world->moderator['a']);
    expect($this->posts->create($world->moderator['a'], $world->open['a'], ['type' => 'poll', 'title' => 'س', 'poll_options' => ['أ', 'ب']]))
        ->toBeInstanceOf(Post::class);
});

it('refuses muted, banned, non-member and other-institution authors with a reason', function (string $who, string $space, string $message): void {
    $world = $this->world;
    $author = $world->{$who}['a'];
    actingAs($author);

    expect(fn () => $this->posts->create($author, $world->{$space}['a'], ['type' => 'discussion', 'body' => '<p>نص</p>']))
        ->toThrow(CommunityException::class, __($message));
})->with([
    'muted' => ['muted', 'open', 'community.errors.muted'],
    'banned' => ['banned', 'open', 'community.errors.banned'],
    'outsider' => ['outsider', 'open', 'community.errors.not_member'],
    'pending requester' => ['requester', 'request', 'community.errors.not_member'],
]);

it('refuses a space of another institution', function (): void {
    $world = $this->world;
    actingAs($world->student['a']);

    expect(fn () => $this->posts->create($world->student['a'], $world->open['b'], ['type' => 'discussion', 'body' => '<p>نص</p>']))
        ->toThrow(CommunityException::class);
});

it('blocks banned words in titles and bodies', function (): void {
    $world = $this->world;
    $settings = app(CommunitySettings::class);
    $settings->banned_words_ar = ['كلمةممنوعة'];
    $settings->save();
    actingAs($world->student['a']);

    expect(fn () => $this->posts->create($world->student['a'], $world->open['a'], ['type' => 'discussion', 'body' => '<p>هذه كلمةممنوعة هنا</p>']))
        ->toThrow(ValidationException::class)
        ->and(fn () => $this->posts->create($world->student['a'], $world->open['a'], ['type' => 'question', 'title' => 'والكلمةممنوعة', 'body' => '<p>نص</p>']))
        ->toThrow(ValidationException::class);
});

it('notifies mentioned members once, and only newly mentioned ones on edit', function (): void {
    Notification::fake();
    $world = $this->world;
    actingAs($world->student['a']);
    $mention = fn ($user): string => '<span data-type="mention" data-id="'.$user->uuid.'" data-label="x">@x</span>';

    $post = $this->posts->create($world->student['a'], $world->open['a'], [
        'type' => 'discussion',
        'body' => '<p>'.$mention($world->moderator['a']).' '.$mention($world->moderator['b']).'</p>',
    ]);

    Notification::assertSentTo($world->moderator['a'], MentionedInContent::class);
    Notification::assertNotSentTo($world->moderator['b'], MentionedInContent::class);

    $this->posts->update($world->student['a'], $post->refresh(), [
        'body' => '<p>'.$mention($world->moderator['a']).' '.$mention($world->owner['a']).'</p>',
    ]);

    Notification::assertSentToTimes($world->moderator['a'], MentionedInContent::class, 1);
    Notification::assertSentTo($world->owner['a'], MentionedInContent::class);
});

it('edits own posts, stamps edited_at and locks poll options after the first vote', function (): void {
    $world = $this->world;
    actingAs($world->student['a']);
    $question = $world->posts['a']['question'];

    $this->posts->update($world->student['a'], $question, ['title' => 'عنوان جديد', 'body' => '<p>نص جديد</p>']);
    expect($question->refresh())->title->toBe('عنوان جديد')->edited_at->not->toBeNull();

    expect(fn () => $this->posts->update($world->moderator['a'], $question, ['title' => 'x', 'body' => '<p>y</p>']))
        ->toThrow(AuthorizationException::class);

    actingAs($world->owner['a']);
    $poll = $world->posts['a']['poll'];
    $this->posts->update($world->owner['a'], $poll, ['title' => 'استطلاع', 'poll_options' => ['أ', 'ب']]);
    expect($poll->pollOptions()->pluck('label')->all())->toBe(['أ', 'ب']);

    DB::table('poll_votes')->insert(['post_id' => $poll->id, 'poll_option_id' => $poll->pollOptions()->first()->id, 'user_id' => $world->student['a']->id, 'created_at' => now()]);
    $this->posts->update($world->owner['a'], $poll->refresh(), ['title' => 'استطلاع', 'poll_options' => ['ج', 'د', 'هـ']]);
    expect($poll->pollOptions()->pluck('label')->all())->toBe(['أ', 'ب']);
});

it('lets the author, the space moderators and community admins delete a post', function (): void {
    $world = $this->world;
    actingAs($world->moderator['a']);

    $this->posts->delete($world->moderator['a'], $world->posts['a']['discussion']);
    expect($world->posts['a']['discussion']->refresh()->trashed())->toBeTrue();

    actingAs($world->outsider['a']);
    expect(fn () => $this->posts->delete($world->outsider['a'], $world->posts['a']['question']))->toThrow(AuthorizationException::class);
});

it('pins at most three posts per space and lets moderators close comments', function (): void {
    $world = $this->world;
    actingAs($world->moderator['a']);

    foreach (['discussion', 'question', 'resource'] as $type) {
        $this->posts->pin($world->moderator['a'], $world->posts['a'][$type]);
    }

    expect(fn () => $this->posts->pin($world->moderator['a'], $world->posts['a']['poll']))
        ->toThrow(CommunityException::class, __('posts.errors.pin_limit', ['max' => 3]));

    $this->posts->unpin($world->moderator['a'], $world->posts['a']['question']);
    $this->posts->pin($world->moderator['a'], $world->posts['a']['poll']);
    expect($world->posts['a']['poll']->refresh()->isPinned())->toBeTrue();

    $this->posts->closeComments($world->moderator['a'], $world->posts['a']['question']);
    expect($world->posts['a']['question']->refresh()->commentsClosed())->toBeTrue()
        ->and($world->student['a']->can('comment', $world->posts['a']['question']))->toBeFalse();

    $this->posts->openComments($world->moderator['a'], $world->posts['a']['question']);
    expect($world->posts['a']['question']->refresh()->commentsClosed())->toBeFalse();

    actingAs($world->student['a']);
    expect(fn () => $this->posts->pin($world->student['a'], $world->posts['a']['question']))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->posts->closeComments($world->student['a'], $world->posts['a']['question']))->toThrow(AuthorizationException::class);
});

it('rate limits posting per member', function (): void {
    $world = $this->world;
    config(['asr.community.limits.posts_per_hour' => 2]);
    RateLimiter::clear('community:posts:'.$world->student['a']->id);
    actingAs($world->student['a']);

    $this->posts->create($world->student['a'], $world->open['a'], ['type' => 'discussion', 'body' => '<p>١</p>']);
    $this->posts->create($world->student['a'], $world->open['a'], ['type' => 'discussion', 'body' => '<p>٢</p>']);

    expect(fn () => $this->posts->create($world->student['a'], $world->open['a'], ['type' => 'discussion', 'body' => '<p>٣</p>']))
        ->toThrow(CommunityException::class);
});

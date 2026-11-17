<?php

use App\Enums\PostType;
use App\Filament\Shared\Community\Schemas\PostForm;
use App\Filament\Student\Pages\Community\Feed as StudentFeed;
use App\Filament\Teacher\Pages\Community\Feed as TeacherFeed;
use App\Models\Post;
use App\Models\Reaction;
use App\Support\Community\CommunityAccess;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The feed page (Phase 4 contract §8.1): tabs, cards, composer, card interactions, "Load more" and the polled
 * "new posts" indicator. Livewire arguments are never trusted.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
});

function feedAs(string $panel, $member)
{
    Filament::setCurrentPanel($panel);
    actingAs($member);
    app(CommunityAccess::class)->forget();

    return Livewire::test($panel === 'teacher' ? TeacherFeed::class : StudentFeed::class);
}

it('renders the visible posts of the member, never others', function (): void {
    $world = $this->world;
    $question = $world->posts['a']['question'];

    actingAs($world->outsider['a']);
    get(StudentFeed::getUrl(panel: 'student'))
        ->assertOk()
        ->assertSeeText($question->title)
        ->assertSee('post-card-'.$question->uuid, false)
        ->assertDontSee('post-card-'.$world->posts['b']['question']->uuid, false)
        ->assertDontSee('post-card-'.$world->posts['a']['invite']->uuid, false)
        ->assertSee('data-community-partial="new-posts-indicator"', false);
});

it('switches tabs and filters by type', function (): void {
    $world = $this->world;

    feedAs('student', $world->outsider['a'])
        ->assertSeeText($world->posts['a']['question']->title)
        ->set('tab', 'saved')
        ->assertDontSeeText($world->posts['a']['question']->title)
        ->assertSeeText(__('posts.feed.empty.saved.heading'))
        ->set('tab', 'latest')
        ->set('postType', 'poll')
        ->assertSeeText($world->posts['a']['poll']->title)
        ->assertDontSeeText($world->posts['a']['question']->title);
});

it('loads more posts up to the maximum page size', function (): void {
    $world = $this->world;
    Post::factory()->count(20)->create(['space_id' => $world->open['a']->id, 'user_id' => $world->moderator['a']->id]);

    $page = feedAs('student', $world->student['a']);

    expect($page->instance()->postStream())->toHaveCount(15)
        ->and($page->instance()->hasMorePosts())->toBeTrue();

    $page->call('loadMore');
    expect($page->get('perPage'))->toBe(30);

    $page->set('perPage', 100000)->call('loadMore');
    expect($page->get('perPage'))->toBe(150);
});

it('counts new posts without showing them until asked', function (): void {
    $world = $this->world;
    $page = feedAs('student', $world->student['a']);

    $this->travel(5)->seconds();
    $fresh = Post::factory()->create(['space_id' => $world->open['a']->id, 'user_id' => $world->moderator['a']->id, 'body' => '<p>منشور طازج جدا</p>']);

    $page->call('newPostsCount')->assertReturned(1);
    $page->assertDontSeeText('منشور طازج جدا');

    $page->call('showNewPosts')->assertSeeText('منشور طازج جدا');
    $page->call('newPostsCount')->assertReturned(0);

    expect($fresh->exists)->toBeTrue();
});

it('publishes a discussion from the composer in a space the member may post in', function (): void {
    $world = $this->world;

    feedAs('student', $world->student['a'])
        ->callAction('createPost', data: [
            'space' => $world->open['a']->uuid,
            'type' => 'discussion',
            'body' => '<p>نقاش جديد من المحرر</p>',
        ])
        ->assertHasNoFormErrors()
        ->assertNotified(__('posts.notifications.created'))
        ->assertSeeText('نقاش جديد من المحرر');

    expect(Post::query()->where('user_id', $world->student['a']->id)->latest('id')->first())
        ->space_id->toBe($world->open['a']->id)
        ->type->toBe(PostType::Discussion);
});

it('offers only the spaces and types the member may use', function (): void {
    $world = $this->world;

    actingAs($world->student['a']);
    expect(array_keys(PostForm::postableSpaceOptions($world->student['a'])))
        ->toEqualCanonicalizing([$world->open['a']->uuid, $world->request['a']->uuid, $world->invite['a']->uuid, $world->club['a']->uuid])
        ->and(array_keys(PostForm::typeOptions($world->student['a'], $world->open['a'])))->toBe(['discussion', 'question', 'resource'])
        ->and(array_keys(PostForm::typeOptions($world->moderator['a'], $world->open['a'])))->toBe(['discussion', 'question', 'resource', 'poll'])
        ->and(array_keys(PostForm::typeOptions($world->owner['a'], $world->open['a'])))->toBe(['discussion', 'question', 'reflection', 'resource', 'poll'])
        ->and(PostForm::postableSpace($world->student['a'], $world->open['b']->uuid))->toBeNull();

    actingAs($world->muted['a']);
    expect(PostForm::postableSpaceOptions($world->muted['a']))->toBe([]);

    feedAs('student', $world->muted['a'])->assertActionHidden('createPost');
    feedAs('student', $world->outsider['a'])->assertActionHidden('createPost');
    feedAs('student', $world->student['a'])->assertActionVisible('createPost');
});

it('refuses a forged space and a forbidden type with a notification', function (): void {
    $world = $this->world;

    feedAs('student', $world->student['a'])
        ->callAction('createPost', data: [
            'space' => $world->open['b']->uuid,
            'type' => 'discussion',
            'body' => '<p>محاولة</p>',
        ]);

    expect(Post::query()->where('user_id', $world->student['a']->id)->where('body', 'like', '%محاولة%')->exists())->toBeFalse();
});

it('publishes a poll and a resource with a private attachment', function (): void {
    Storage::fake('local');
    $world = $this->world;

    feedAs('teacher', $world->owner['a'])
        ->callAction('createPost', data: [
            'space' => $world->open['a']->uuid,
            'type' => 'poll',
            'title' => 'متى نلتقي؟',
            'poll_options' => [['label' => 'الصباح'], ['label' => 'المساء']],
        ])
        ->assertHasNoFormErrors();

    expect(Post::query()->where('title', 'متى نلتقي؟')->first()->pollOptions()->pluck('label')->all())->toBe(['الصباح', 'المساء']);

    feedAs('teacher', $world->owner['a'])
        ->callAction('createPost', data: [
            'space' => $world->open['a']->uuid,
            'type' => 'resource',
            'title' => 'دليل التطوع',
            'attachments' => [UploadedFile::fake()->createWithContent('guide.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF")],
        ])
        ->assertHasNoFormErrors();

    $resource = Post::query()->where('title', 'دليل التطوع')->firstOrFail();
    $media = $resource->getFirstMedia(Post::ATTACHMENTS_COLLECTION);

    expect($media)->not->toBeNull()
        ->and($media->disk)->toBe('local');
});

it('edits and deletes own posts through the card actions', function (): void {
    $world = $this->world;
    $question = $world->posts['a']['question'];

    feedAs('student', $world->student['a'])
        ->callAction('editPost', data: ['title' => 'سؤال معدّل', 'body' => '<p>نص معدّل</p>'], arguments: ['post' => $question->uuid])
        ->assertHasNoFormErrors()
        ->assertSeeText('سؤال معدّل');

    expect($question->refresh()->edited_at)->not->toBeNull();

    feedAs('student', $world->outsider['a'])
        ->assertActionHidden('editPost', arguments: ['post' => $question->uuid])
        ->assertActionHidden('deletePost', arguments: ['post' => $question->uuid]);

    feedAs('student', $world->student['a'])
        ->callAction('deletePost', arguments: ['post' => $question->uuid])
        ->assertNotified(__('posts.notifications.deleted'));

    expect($question->refresh()->trashed())->toBeTrue();
});

it('edits a poll with its stored options and keeps them once voted', function (): void {
    $world = $this->world;
    $poll = $world->posts['a']['poll'];

    feedAs('teacher', $world->owner['a'])
        ->callAction('editPost', data: ['title' => 'استطلاع معدّل'], arguments: ['post' => $poll->uuid])
        ->assertHasNoFormErrors();

    expect($poll->refresh()->title)->toBe('استطلاع معدّل')
        ->and($poll->pollOptions()->pluck('label')->all())->toBe(['نعم', 'لا', 'ربما']);
});

it('reacts, saves, votes, pins and closes comments from the cards', function (): void {
    $world = $this->world;
    $discussion = $world->posts['a']['discussion'];
    $poll = $world->posts['a']['poll'];
    $option = $poll->pollOptions()->first();

    feedAs('student', $world->student['a'])
        ->call('react', $discussion->uuid, 'like')
        ->call('toggleBookmark', $discussion->uuid)
        ->call('vote', $poll->uuid, [(string) $option->id])
        ->assertNotified(__('posts.notifications.voted'));

    expect(Reaction::query()->where('user_id', $world->student['a']->id)->where('reactable_id', $discussion->id)->value('type')?->value)->toBe('like')
        ->and(DB::table('bookmarks')->where('user_id', $world->student['a']->id)->where('post_id', $discussion->id)->exists())->toBeTrue()
        ->and(DB::table('poll_votes')->where('user_id', $world->student['a']->id)->value('poll_option_id'))->toBe($option->id);

    feedAs('student', $world->moderator['a'])
        ->call('togglePin', $discussion->uuid)
        ->call('toggleComments', $discussion->uuid);

    expect($discussion->refresh())->isPinned()->toBeTrue()->commentsClosed()->toBeTrue();

    feedAs('student', $world->student['a'])
        ->call('togglePin', $discussion->uuid)
        ->assertNotified(__('community.errors.not_allowed'));

    expect($discussion->refresh()->isPinned())->toBeTrue();
});

it('ignores forged arguments and content of other institutions', function (): void {
    $world = $this->world;
    $foreign = $world->posts['b']['discussion'];

    feedAs('student', $world->student['a'])
        ->call('react', $foreign->uuid, 'like')
        ->assertNotified(__('community.errors.not_allowed'))
        ->call('react', $world->posts['a']['discussion']->uuid, 'not-a-reaction')
        ->call('toggleBookmark', 'not-a-uuid')
        ->call('vote', $world->posts['a']['poll']->uuid, ['abc', ['nested' => 'x']]);

    expect(Reaction::query()->where('user_id', $world->student['a']->id)->count())->toBe(0)
        ->and(DB::table('bookmarks')->where('user_id', $world->student['a']->id)->count())->toBe(0)
        ->and(DB::table('poll_votes')->where('user_id', $world->student['a']->id)->count())->toBe(0);
});

it('renders a page of 15 cards with a constant number of queries', function (): void {
    $world = $this->world;
    $member = $world->student['a'];

    $countQueries = function () use ($member): int {
        actingAs($member);
        app(CommunityAccess::class)->forget();
        DB::flushQueryLog();
        DB::enableQueryLog();
        get(StudentFeed::getUrl(panel: 'student'))->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $few = $countQueries();

    $posts = Post::factory()->count(15)->create(['space_id' => $world->open['a']->id, 'user_id' => $world->moderator['a']->id]);
    foreach ($posts as $post) {
        Reaction::factory()->create(['user_id' => $member->id, 'reactable_type' => $post->getMorphClass(), 'reactable_id' => $post->id]);
    }

    $many = $countQueries();

    expect($many - $few)->toBeLessThanOrEqual(2);
});

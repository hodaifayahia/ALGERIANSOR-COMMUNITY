<?php

use App\Enums\FeedTab;
use App\Enums\PostType;
use App\Enums\ReactionType;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\User;
use App\Settings\FeatureSettings;
use App\Support\Community\CommunityAccess;
use App\Support\Community\FeedQuery;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;

/*
 * FeedQuery (Phase 4 contract §6): the feed tabs and the space stream apply exactly PostPolicy::view.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    $this->feed = app(FeedQuery::class);
});

/**
 * @return list<int>
 */
function feedIds(User $viewer, FeedTab $tab = FeedTab::Latest, ?PostType $type = null): array
{
    CurrentInstitution::instance()->forget();
    actingAs($viewer);
    app(CommunityAccess::class)->forget();

    return app(FeedQuery::class)->feed($viewer, $tab, $type)->pluck('posts.id')->map(fn ($id): int => (int) $id)->all();
}

it('shows exactly the posts PostPolicy::view allows, for every member of the world', function (): void {
    $world = $this->world;
    $all = CurrentInstitution::instance()->runUnrestricted(fn () => Post::withoutGlobalScopes()->pluck('id')->all());

    foreach (['a', 'b'] as $key) {
        foreach ([...$world->participantsOf($key), 'admin' => $world->admin[$key]] as $role => $viewer) {
            $listed = feedIds($viewer);

            $allowed = collect($all)
                ->filter(function (int $id) use ($viewer): bool {
                    $post = Post::withoutGlobalScopes()->find($id);

                    return $post !== null && $viewer->can('view', $post) && ! $viewer->checkPermissionTo('Moderate:Post');
                })
                ->values()
                ->all();

            expect(collect($listed)->sort()->values()->all())->toBe(collect($allowed)->sort()->values()->all(), "viewer {$role} of {$key}");
        }
    }
});

it('keeps the feed consistent with the policy for trashed spaces, deleted authors and hidden posts', function (): void {
    $world = $this->world;
    $moderatorView = feedIds($world->moderator['a']);
    $studentView = feedIds($world->outsider['a']);

    expect($moderatorView)->toContain($world->posts['a']['hidden']->id)
        ->and($studentView)->not->toContain($world->posts['a']['hidden']->id)
        ->and(feedIds($world->student['a']))->toContain($world->posts['a']['hidden']->id);

    $world->open['a']->delete();
    expect(feedIds($world->student['a']))->not->toContain($world->posts['a']['discussion']->id);
    $world->open['a']->restore();

    $world->owner['a']->delete();
    expect(feedIds($world->student['a']))->not->toContain($world->posts['a']['reflection']->id);
});

it('returns nothing when the community module is off or to non-participants', function (): void {
    expect(feedIds($this->world->partner))->toBe([])
        ->and(feedIds($this->world->national))->toBe([]);

    $settings = app(FeatureSettings::class);
    $settings->community = false;
    $settings->save();

    expect(feedIds($this->world->student['a']))->toBe([]);
});

it('orders the latest tab newest first and filters by type', function (): void {
    $world = $this->world;
    $this->travel(1)->minutes();
    $newest = Post::factory()->create(['space_id' => $world->open['a']->id, 'user_id' => $world->student['a']->id]);

    $ids = feedIds($world->student['a']);

    expect($ids[0])->toBe($newest->id)
        ->and(feedIds($world->student['a'], FeedTab::Latest, PostType::Poll))->toBe([$world->posts['a']['poll']->id]);
});

it('limits "my spaces" to active memberships and "saved" to bookmarks', function (): void {
    $world = $this->world;

    expect(feedIds($world->outsider['a'], FeedTab::MySpaces))->toBe([])
        ->and(feedIds($world->outsider['a']))->not->toBe([]);

    DB::table('bookmarks')->insert(['user_id' => $world->outsider['a']->id, 'post_id' => $world->posts['a']['question']->id, 'created_at' => now()]);
    DB::table('bookmarks')->insert(['user_id' => $world->outsider['a']->id, 'post_id' => $world->posts['a']['invite']->id, 'created_at' => now()]);

    expect(feedIds($world->outsider['a'], FeedTab::Saved))->toBe([$world->posts['a']['question']->id]);
});

it('ranks popular posts of the week by reactions plus twice the visible comments', function (): void {
    $world = $this->world;
    $question = $world->posts['a']['question'];
    $resource = $world->posts['a']['resource'];

    foreach ([$world->owner['a'], $world->moderator['a'], $world->muted['a']] as $user) {
        Reaction::factory()->create(['user_id' => $user->id, 'reactable_type' => $resource->getMorphClass(), 'reactable_id' => $resource->id, 'type' => ReactionType::Like]);
    }

    Comment::factory()->count(2)->create(['post_id' => $question->id, 'user_id' => $world->owner['a']->id]);
    Comment::factory()->hidden()->count(3)->create(['post_id' => $resource->id, 'user_id' => $world->owner['a']->id]);

    $old = Post::factory()->create(['space_id' => $world->open['a']->id, 'user_id' => $world->student['a']->id, 'created_at' => now()->subDays(8)]);
    Comment::factory()->count(5)->create(['post_id' => $old->id, 'user_id' => $world->owner['a']->id]);

    $ids = feedIds($world->student['a'], FeedTab::Popular);

    expect(array_slice($ids, 0, 2))->toBe([$question->id, $resource->id])
        ->and($ids)->not->toContain($old->id);
});

it('lists a space with pinned posts first, then the latest', function (): void {
    $world = $this->world;
    $world->posts['a']['question']->forceFill(['pinned_at' => now()])->save();
    actingAs($world->student['a']);

    $ids = $this->feed->space($world->student['a'], $world->open['a'])->pluck('posts.id')->all();

    expect($ids[0])->toBe($world->posts['a']['question']->id)
        ->and($ids)->not->toContain($world->posts['a']['invite']->id)
        ->and($this->feed->space($world->outsider['a'], $world->invite['a'])->count())->toBe(0);
});

it('counts the posts newer than a moment', function (): void {
    $world = $this->world;
    actingAs($world->student['a']);
    $since = now();
    $this->travel(5)->seconds();

    Post::factory()->count(2)->create(['space_id' => $world->open['a']->id, 'user_id' => $world->moderator['a']->id]);
    Post::factory()->create(['space_id' => $world->open['b']->id, 'user_id' => $world->moderator['b']->id]);

    expect($this->feed->countNewerThan($this->feed->feed($world->student['a'], FeedTab::Latest), $since))->toBe(2)
        ->and($this->feed->countNewerThan($this->feed->space($world->student['a'], $world->open['a']), $since))->toBe(2);
});

it('loads the card data without lazy loading', function (): void {
    $world = $this->world;
    $poll = $world->posts['a']['poll'];
    $option = $poll->pollOptions()->first();
    DB::table('poll_votes')->insert(['post_id' => $poll->id, 'poll_option_id' => $option->id, 'user_id' => $world->student['a']->id, 'created_at' => now()]);
    Reaction::factory()->create(['user_id' => $world->student['a']->id, 'reactable_type' => $poll->getMorphClass(), 'reactable_id' => $poll->id, 'type' => ReactionType::Celebrate]);
    DB::table('bookmarks')->insert(['user_id' => $world->student['a']->id, 'post_id' => $poll->id, 'created_at' => now()]);
    actingAs($world->student['a']);

    $card = $this->feed->withCardData($this->feed->feed($world->student['a'], FeedTab::Latest), $world->student['a'])
        ->get()
        ->firstWhere('id', $poll->id);

    expect($card->viewer_reaction)->toBe('celebrate')
        ->and((int) $card->viewer_bookmarked)->toBe(1)
        ->and((int) $card->reactions_celebrate_count)->toBe(1)
        ->and((int) $card->visible_comments_count)->toBe(2)
        ->and($card->relationLoaded('author'))->toBeTrue()
        ->and($card->relationLoaded('space'))->toBeTrue()
        ->and((int) $card->pollOptions->firstWhere('id', $option->id)->votes_count)->toBe(1)
        ->and((int) $card->pollOptions->firstWhere('id', $option->id)->viewer_votes)->toBe(1);
});

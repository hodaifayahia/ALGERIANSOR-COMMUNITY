<?php

use App\Enums\ReactionType;
use App\Models\Post;
use App\Models\Reaction;
use App\Support\Community\CommunityException;
use App\Support\Community\PostInteractions;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;

/*
 * PostInteractions (Phase 4 contract §6, ADR P4-I): one reaction per member per item, bookmarks, poll votes.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
    $this->interactions = app(PostInteractions::class);
});

it('toggles and changes a reaction on a post, one per member', function (): void {
    $world = $this->world;
    $post = $world->posts['a']['discussion'];
    actingAs($world->student['a']);

    expect($this->interactions->react($world->student['a'], $post, ReactionType::Like))->toBe(ReactionType::Like)
        ->and($this->interactions->react($world->student['a'], $post, ReactionType::Insightful))->toBe(ReactionType::Insightful)
        ->and($post->reactions()->count())->toBe(1)
        ->and($post->reactions()->first()->type)->toBe(ReactionType::Insightful)
        ->and($this->interactions->react($world->student['a'], $post, ReactionType::Insightful))->toBeNull()
        ->and($post->reactions()->count())->toBe(0);
});

it('reacts to comments and refuses hidden content, non-members and other institutions', function (): void {
    $world = $this->world;
    $comment = $world->comments['a']['question'];
    actingAs($world->student['a']);

    expect($this->interactions->react($world->student['a'], $comment, ReactionType::Support))->toBe(ReactionType::Support)
        ->and(Reaction::query()->where('reactable_type', $comment->getMorphClass())->where('reactable_id', $comment->id)->count())->toBe(1);

    actingAs($world->moderator['a']);
    expect(fn () => $this->interactions->react($world->moderator['a'], $world->posts['a']['hidden'], ReactionType::Like))
        ->toThrow(AuthorizationException::class);

    actingAs($world->outsider['a']);
    expect(fn () => $this->interactions->react($world->outsider['a'], $world->posts['a']['discussion'], ReactionType::Like))
        ->toThrow(AuthorizationException::class);

    actingAs($world->student['b']);
    expect(fn () => $this->interactions->react($world->student['b'], $world->posts['a']['discussion'], ReactionType::Like))
        ->toThrow(AuthorizationException::class);
});

it('rate limits reactions per member', function (): void {
    $world = $this->world;
    config(['asr.community.limits.reactions_per_minute' => 2]);
    RateLimiter::clear('community:reactions:'.$world->student['a']->id);
    actingAs($world->student['a']);

    $this->interactions->react($world->student['a'], $world->posts['a']['discussion'], ReactionType::Like);
    $this->interactions->react($world->student['a'], $world->posts['a']['question'], ReactionType::Like);

    expect(fn () => $this->interactions->react($world->student['a'], $world->posts['a']['resource'], ReactionType::Like))
        ->toThrow(CommunityException::class, __('community.errors.rate_limited'));
});

it('saves and unsaves posts the member can view', function (): void {
    $world = $this->world;
    actingAs($world->outsider['a']);

    expect($this->interactions->toggleBookmark($world->outsider['a'], $world->posts['a']['question']))->toBeTrue()
        ->and(DB::table('bookmarks')->where('user_id', $world->outsider['a']->id)->count())->toBe(1)
        ->and($this->interactions->toggleBookmark($world->outsider['a'], $world->posts['a']['question']))->toBeFalse()
        ->and(DB::table('bookmarks')->where('user_id', $world->outsider['a']->id)->count())->toBe(0)
        ->and(fn () => $this->interactions->toggleBookmark($world->outsider['a'], $world->posts['a']['invite']))->toThrow(AuthorizationException::class);
});

it('records one vote and lets the member change it until the poll closes', function (): void {
    $world = $this->world;
    $poll = $world->posts['a']['poll'];
    [$yes, $no, $maybe] = $poll->pollOptions()->pluck('id')->all();
    actingAs($world->student['a']);

    $this->interactions->vote($world->student['a'], $poll, [$yes]);
    $this->interactions->vote($world->student['a'], $poll, [$no]);

    expect(DB::table('poll_votes')->where('user_id', $world->student['a']->id)->pluck('poll_option_id')->all())->toBe([$no])
        ->and(fn () => $this->interactions->vote($world->student['a'], $poll, [$yes, $no]))->toThrow(CommunityException::class)
        ->and(fn () => $this->interactions->vote($world->student['a'], $poll, []))->toThrow(CommunityException::class)
        ->and(fn () => $this->interactions->vote($world->student['a'], $poll, [$world->posts['b']['poll']->pollOptions()->withoutGlobalScopes()->value('id') ?? 999999]))->toThrow(CommunityException::class);

    $poll->forceFill(['poll_closes_at' => now()->subMinute()])->save();

    expect(fn () => $this->interactions->vote($world->student['a'], $poll->refresh(), [$maybe]))
        ->toThrow(CommunityException::class, __('community.errors.poll_closed'));
});

it('accepts several options when the poll allows it and refuses non-members', function (): void {
    $world = $this->world;
    $poll = Post::factory()->poll(['أ', 'ب', 'ج'], multiple: true)->create(['space_id' => $world->open['a']->id, 'user_id' => $world->owner['a']->id]);
    $ids = $poll->pollOptions()->pluck('id')->all();
    actingAs($world->student['a']);

    $this->interactions->vote($world->student['a'], $poll, [$ids[0], $ids[2]]);
    expect(DB::table('poll_votes')->where('post_id', $poll->id)->count())->toBe(2);

    actingAs($world->outsider['a']);
    expect(fn () => $this->interactions->vote($world->outsider['a'], $poll, [$ids[0]]))->toThrow(AuthorizationException::class);
});

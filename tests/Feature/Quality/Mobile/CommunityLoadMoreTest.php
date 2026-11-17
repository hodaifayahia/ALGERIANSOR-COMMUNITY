<?php

use App\Filament\Shared\Community\Pages\PostPage;
use App\Filament\Shared\Community\Pages\SpacePage;
use App\Filament\Student\Pages\Community\ViewPost as StudentViewPost;
use App\Filament\Student\Pages\Community\ViewSpace as StudentViewSpace;
use App\Models\Comment;
use App\Models\Post;
use App\Models\SpaceMember;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Community\Support\CommunityWorld;

use function Pest\Laravel\actingAs;

/*
 * Known limitations fixed by Phase 9 (contract §7.6.1-2): a post shows its newest top-level comments with
 * "load more" (best answer always first, bounded), and the space members tab loads more members in steps.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CommunityWorld::create();
    config()->set('asr.community.comments_per_page', 20);
});

/**
 * Replaces the comments of the post with $count top-level comments «تعليق-{n}-ن», oldest first; the oldest is the
 * best answer.
 */
function loadMoreThread(CommunityWorld $world, Post $post, int $count): void
{
    CurrentInstitution::instance()->runUnrestricted(function () use ($world, $post, $count): bool {
        Comment::withoutGlobalScopes()->where('post_id', $post->getKey())->forceDelete();

        foreach (range(1, $count) as $n) {
            Comment::factory()->create([
                'post_id' => $post->getKey(),
                'institution_id' => $world->a->getKey(),
                'user_id' => $world->owner['a']->getKey(),
                'body' => "<p>تعليق-{$n}-ن</p>",
                'created_at' => now()->subMinutes(500 - $n),
                'best_answer_at' => $n === 1 ? now() : null,
            ]);
        }

        return true;
    });
}

function loadMorePostPage(CommunityWorld $world, Post $post): mixed
{
    Filament::setCurrentPanel('student');
    actingAs($world->student['a']);

    return Livewire::test(StudentViewPost::class, ['post' => $post]);
}

describe('comments', function (): void {
    it('shows the newest 20 top-level comments with the best answer first, then 40 after load more', function (): void {
        $world = $this->world;
        $post = $world->posts['a']['discussion'];
        loadMoreThread($world, $post, 45);

        loadMorePostPage($world, $post)
            ->assertSet('commentsLimit', 0)
            ->assertSeeInOrder(['تعليق-1-ن', __('comments.earlier', ['count' => 24]), 'تعليق-26-ن', 'تعليق-45-ن'])
            ->assertDontSee('تعليق-25-ن')
            ->assertSee(__('comments.count', ['count' => 45]))
            ->assertSee(__('comments.load_more'))
            ->call('loadMoreComments')
            ->assertSet('commentsLimit', 40)
            ->assertSee('تعليق-6-ن')
            ->assertDontSee('تعليق-5-ن')
            ->assertSee(__('comments.earlier', ['count' => 4]))
            ->call('loadMoreComments')
            ->assertSet('commentsLimit', 60)
            ->assertSee('تعليق-2-ن')
            ->assertDontSee(__('comments.load_more'));
    });

    it('clamps the limit sent by the client', function (): void {
        $world = $this->world;
        $post = $world->posts['a']['discussion'];
        loadMoreThread($world, $post, 25);

        loadMorePostPage($world, $post)
            ->set('commentsLimit', -10)
            ->assertDontSee('تعليق-5-ن')
            ->assertSee('تعليق-6-ن')
            ->set('commentsLimit', 1_000_000)
            ->assertSee('تعليق-2-ن')
            ->assertDontSee(__('comments.load_more'))
            ->call('loadMoreComments')
            ->assertSet('commentsLimit', PostPage::COMMENTS_MAX);
    });

    it('keeps the query count constant when more comments are shown', function (): void {
        $world = $this->world;
        $post = $world->posts['a']['discussion'];
        loadMoreThread($world, $post, 45);
        $page = loadMorePostPage($world, $post);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $page->call('$refresh');
        $first = count(DB::getQueryLog());

        DB::flushQueryLog();
        $page->call('loadMoreComments');
        $second = count(DB::getQueryLog());
        DB::disableQueryLog();

        expect($second)->toBe($first);
    });
});

describe('space members', function (): void {
    it('lists members in steps of MEMBERS_LIMIT with a load more button', function (): void {
        $world = $this->world;
        $space = $world->open['a'];

        CurrentInstitution::instance()->runUnrestricted(function () use ($world, $space): bool {
            User::factory()->student()->forInstitution($world->a)->count(SpacePage::MEMBERS_LIMIT + 5)->create()
                ->each(fn (User $user) => SpaceMember::factory()->create([
                    'space_id' => $space->getKey(),
                    'user_id' => $user->getKey(),
                    'joined_at' => now()->subDay(),
                ]));

            return true;
        });

        Filament::setCurrentPanel('student');
        actingAs($world->student['a']);

        $page = Livewire::test(StudentViewSpace::class, ['space' => $space, 'tab' => 'members'])
            ->assertSee(__('spaces.members.load_more'));

        $total = SpaceMember::withoutGlobalScopes()->where('space_id', $space->getKey())->active()->count();
        expect($total)->toBeGreaterThan(SpacePage::MEMBERS_LIMIT)
            ->and($page->instance()->memberGroups()['active'])->toHaveCount(SpacePage::MEMBERS_LIMIT);

        $page->call('loadMoreMembers')
            ->assertSet('membersLimit', SpacePage::MEMBERS_LIMIT * 2)
            ->assertDontSee(__('spaces.members.load_more'));

        expect($page->instance()->memberGroups()['active']->count())->toBe($total);
    });

    it('clamps the members limit sent by the client', function (): void {
        $world = $this->world;
        Filament::setCurrentPanel('student');
        actingAs($world->student['a']);

        $page = Livewire::test(StudentViewSpace::class, ['space' => $world->open['a'], 'tab' => 'members'])
            ->set('membersLimit', -3);
        expect($page->instance()->membersLimit())->toBe(SpacePage::MEMBERS_LIMIT);

        $page->set('membersLimit', 10_000_000)->call('loadMoreMembers')
            ->assertSet('membersLimit', SpacePage::MEMBERS_MAX);
        expect($page->instance()->membersLimit())->toBe(SpacePage::MEMBERS_MAX);
    });
});

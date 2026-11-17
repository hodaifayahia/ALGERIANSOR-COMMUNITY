<?php

use App\Enums\PostType;
use App\Models\Comment;
use App\Models\ContentReport;
use App\Models\Post;
use App\Models\Reaction;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Settings\FeatureSettings;
use App\Support\Community\CommunityAccess;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * Policy matrix of the community (Phase 4 contract §5.2): ability × role × membership × institution.
 */

beforeEach(function (): void {
    $this->world = CommunityWorld::create();
});

function communityAllows(User $user, string $ability, mixed ...$arguments): bool
{
    app(CommunityAccess::class)->forget();

    return Gate::forUser($user)->allows($ability, $arguments);
}

it('decides who sees a space', function (string $member, string $space, bool $expected): void {
    $world = $this->world;
    $user = $member === 'national' ? $world->national : ($member === 'partner' ? $world->partner : $world->{$member}['a']);

    expect(communityAllows($user, 'view', $world->{$space}['a']))->toBe($expected);
})->with([
    'owner / invite' => ['owner', 'invite', true],
    'student / open' => ['student', 'open', true],
    'outsider / open' => ['outsider', 'open', true],
    'outsider / request' => ['outsider', 'request', true],
    'outsider / invite' => ['outsider', 'invite', false],
    'invitee / invite' => ['invitee', 'invite', true],
    'requester / request' => ['requester', 'request', true],
    'banned / open' => ['banned', 'open', false],
    'banned / request' => ['banned', 'request', true],
    'admin / invite' => ['admin', 'invite', true],
    'national / invite' => ['national', 'invite', true],
    'partner / open' => ['partner', 'open', false],
]);

it('never shows a space of another institution to members or institution administrators', function (): void {
    $world = $this->world;

    foreach ([...$world->participantsOf('a'), $world->admin['a']] as $user) {
        foreach (['open', 'request', 'invite', 'club'] as $space) {
            expect(communityAllows($user, 'view', $world->{$space}['b']))->toBeFalse()
                ->and(communityAllows($user, 'update', $world->{$space}['b']))->toBeFalse();
        }
    }

    expect(communityAllows($world->national, 'view', $world->invite['b']))->toBeTrue();
});

it('lets non-members read open spaces only', function (): void {
    $world = $this->world;

    expect(communityAllows($world->outsider['a'], 'viewPosts', $world->open['a']))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'viewPosts', $world->request['a']))->toBeFalse()
        ->and(communityAllows($world->requester['a'], 'viewPosts', $world->request['a']))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'viewPosts', $world->request['a']))->toBeTrue()
        ->and(communityAllows($world->banned['a'], 'viewPosts', $world->open['a']))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'viewPosts', $world->open['a']))->toBeFalse();
});

it('decides joining, requests, invitations and leaving', function (): void {
    $world = $this->world;

    expect(communityAllows($world->outsider['a'], 'join', $world->open['a']))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'join', $world->request['a']))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'requestToJoin', $world->request['a']))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'requestToJoin', $world->club['a']))->toBeTrue()
        ->and(communityAllows($world->outsider['b'], 'join', $world->open['a']))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'join', $world->open['a']))->toBeFalse()
        ->and(communityAllows($world->banned['a'], 'join', $world->open['a']))->toBeFalse()
        ->and(communityAllows($world->requester['a'], 'requestToJoin', $world->request['a']))->toBeFalse()
        ->and(communityAllows($world->invitee['a'], 'respondToInvitation', $world->invite['a']))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'respondToInvitation', $world->invite['a']))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'leave', $world->open['a']))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'leave', $world->open['a']))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'leave', $world->open['a']))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'join', $world->open['a']))->toBeFalse();
});

it('decides posting, moderating and managing a space', function (): void {
    $world = $this->world;
    $open = $world->open['a'];

    expect(communityAllows($world->student['a'], 'post', $open))->toBeTrue()
        ->and(communityAllows($world->muted['a'], 'post', $open))->toBeFalse()
        ->and(communityAllows($world->banned['a'], 'post', $open))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'post', $open))->toBeFalse()
        ->and(communityAllows($world->moderator['a'], 'moderate', $open))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'moderate', $open))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'moderate', $open))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'moderate', $open))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'manageMembers', $open))->toBeTrue()
        ->and(communityAllows($world->admin['b'], 'manageMembers', $open))->toBeFalse()
        ->and(communityAllows($world->moderator['a'], 'manageMembers', $open))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'manageModerators', $open))->toBeFalse()
        ->and(communityAllows($world->owner['a'], 'manageModerators', $open))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'update', $open))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'delete', $open))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'update', $open))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'update', $open))->toBeTrue()
        ->and(communityAllows($world->admin['a'], 'restore', $open))->toBeTrue()
        ->and(communityAllows($world->admin['a'], 'forceDelete', $open))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'restore', $open))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'restoreAny', Space::class))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'forceDeleteAny', Space::class))->toBeFalse();
});

it('lets teachers and administrators create spaces, never students or partners', function (): void {
    $world = $this->world;

    expect(communityAllows($world->owner['a'], 'create', Space::class))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'create', Space::class))->toBeFalse()
        ->and(communityAllows($world->partner, 'create', Space::class))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'create', Space::class))->toBeTrue()
        ->and(communityAllows($world->admin['a'], 'viewAny', Space::class))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'viewAny', Space::class))->toBeFalse();
});

it('decides who sees a post', function (): void {
    $world = $this->world;
    $discussion = $world->posts['a']['discussion'];
    $hidden = $world->posts['a']['hidden'];

    expect(communityAllows($world->outsider['a'], 'view', $discussion))->toBeTrue()
        ->and(communityAllows($world->banned['a'], 'view', $discussion))->toBeFalse()
        ->and(communityAllows($world->student['b'], 'view', $discussion))->toBeFalse()
        ->and(communityAllows($world->admin['b'], 'view', $discussion))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'view', $discussion))->toBeTrue()
        ->and(communityAllows($world->national, 'view', $discussion))->toBeTrue()
        ->and(communityAllows($world->partner, 'view', $discussion))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'view', $hidden))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'view', $hidden))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'view', $hidden))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'view', $world->posts['a']['invite']))->toBeFalse()
        ->and(communityAllows($world->invitee['a'], 'view', $world->posts['a']['invite']))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'view', $world->posts['a']['invite']))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'view', $world->posts['a']['request']))->toBeFalse();
});

it('hides posts of deleted spaces and deleted authors, and every post while the module is off', function (): void {
    $world = $this->world;
    $discussion = $world->posts['a']['discussion'];

    $world->student['a']->delete();
    expect(communityAllows($world->outsider['a'], 'view', $discussion->fresh()))->toBeFalse();

    $reflection = $world->posts['a']['reflection'];
    expect(communityAllows($world->outsider['a'], 'view', $reflection->fresh()))->toBeTrue();

    $world->open['a']->delete();
    expect(communityAllows($world->outsider['a'], 'view', $reflection->fresh()))->toBeFalse();

    $settings = app(FeatureSettings::class);
    $settings->community = false;
    $settings->save();

    expect(communityAllows($world->moderator['a'], 'view', $world->posts['a']['invite']->fresh()))->toBeFalse();
});

it('limits post types by role', function (): void {
    $world = $this->world;
    $open = $world->open['a'];

    expect(communityAllows($world->student['a'], 'createIn', Post::class, $open, PostType::Discussion))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'createIn', Post::class, $open, PostType::Reflection))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'createIn', Post::class, $open, PostType::Poll))->toBeFalse()
        ->and(communityAllows($world->moderator['a'], 'createIn', Post::class, $open, PostType::Poll))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'createIn', Post::class, $open, PostType::Reflection))->toBeFalse()
        ->and(communityAllows($world->owner['a'], 'createIn', Post::class, $open, PostType::Reflection))->toBeTrue()
        ->and(communityAllows($world->muted['a'], 'createIn', Post::class, $open, PostType::Discussion))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'createIn', Post::class, $open, PostType::Discussion))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'create', Post::class))->toBeTrue()
        ->and(communityAllows($world->admin['a'], 'create', Post::class))->toBeFalse();
});

it('decides edits, deletion and interactions on posts', function (): void {
    $world = $this->world;
    $discussion = $world->posts['a']['discussion'];
    $poll = $world->posts['a']['poll'];
    $question = $world->posts['a']['question'];

    expect(communityAllows($world->student['a'], 'update', $discussion))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'update', $discussion))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'update', $world->posts['a']['hidden']))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'delete', $discussion))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'delete', $discussion))->toBeTrue()
        ->and(communityAllows($world->admin['a'], 'delete', $discussion))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'delete', $discussion))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'restore', $discussion))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'restore', $discussion))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'forceDelete', $discussion))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'react', $discussion))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'react', $discussion))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'bookmark', $discussion))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'comment', $discussion))->toBeTrue()
        ->and(communityAllows($world->muted['a'], 'comment', $discussion))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'report', $discussion))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'report', $discussion))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'vote', $poll))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'vote', $discussion))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'vote', $poll))->toBeFalse()
        ->and(communityAllows($world->moderator['a'], 'pin', $discussion))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'pin', $discussion))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'hide', $discussion))->toBeTrue()
        ->and(communityAllows($world->admin['b'], 'hide', $discussion))->toBeFalse()
        ->and(communityAllows($world->moderator['a'], 'unhide', $discussion))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'chooseBestAnswer', $question))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'chooseBestAnswer', $question))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'chooseBestAnswer', $question))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'chooseBestAnswer', $discussion))->toBeFalse();

    $discussion->forceFill(['comments_closed_at' => now()])->save();
    $poll->forceFill(['poll_closes_at' => now()->subMinute()])->save();

    expect(communityAllows($world->student['a'], 'comment', $discussion))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'vote', $poll))->toBeFalse();
});

it('decides comments', function (): void {
    $world = $this->world;
    $comment = $world->comments['a']['discussion'];
    $hidden = Comment::factory()->hidden()->create(['post_id' => $world->posts['a']['discussion']->id, 'user_id' => $world->student['a']->id]);

    expect(communityAllows($world->outsider['a'], 'view', $comment))->toBeTrue()
        ->and(communityAllows($world->student['b'], 'view', $comment))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'view', $hidden))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'view', $hidden))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'view', $hidden))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'update', $comment))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'update', $comment))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'update', $hidden))->toBeFalse()
        ->and(communityAllows($world->moderator['a'], 'delete', $comment))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'delete', $comment))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'delete', $comment))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'delete', $comment))->toBeTrue()
        ->and(communityAllows($world->admin['b'], 'delete', $comment))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'reply', $comment))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'reply', $comment))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'react', $comment))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'report', $comment))->toBeTrue()
        ->and(communityAllows($world->moderator['a'], 'report', $comment))->toBeFalse()
        ->and(communityAllows($world->owner['a'], 'hide', $comment))->toBeTrue()
        ->and(communityAllows($world->student['a'], 'hide', $comment))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'restore', $comment))->toBeTrue();
});

it('opens the report queue to administrators of the report institution', function (): void {
    $world = $this->world;

    $report = CurrentInstitution::instance()->runUnrestricted(fn (): ContentReport => ContentReport::factory()
        ->against($world->posts['a']['discussion'], $world->outsider['a'])
        ->create());

    expect(communityAllows($world->admin['a'], 'viewAny', ContentReport::class))->toBeTrue()
        ->and(communityAllows($world->admin['a'], 'view', $report))->toBeTrue()
        ->and(communityAllows($world->admin['a'], 'resolve', $report))->toBeTrue()
        ->and(communityAllows($world->admin['b'], 'view', $report))->toBeFalse()
        ->and(communityAllows($world->national, 'resolve', $report))->toBeTrue()
        ->and(communityAllows($world->owner['a'], 'view', $report))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'update', $report))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'delete', $report))->toBeFalse();
});

it('guards membership rows, reactions and poll options through their parent', function (): void {
    $world = $this->world;
    $membership = SpaceMember::query()->where('space_id', $world->open['a']->id)->where('user_id', $world->student['a']->id)->firstOrFail();
    $reaction = Reaction::factory()->on($world->posts['a']['discussion'])->create(['user_id' => $world->student['a']->id]);
    $option = $world->posts['a']['poll']->pollOptions()->firstOrFail();

    expect(communityAllows($world->admin['a'], 'update', $membership))->toBeTrue()
        ->and(communityAllows($world->admin['b'], 'update', $membership))->toBeFalse()
        ->and(communityAllows($world->owner['a'], 'update', $membership))->toBeFalse()
        ->and(communityAllows($world->admin['a'], 'viewAny', SpaceMember::class))->toBeTrue()
        ->and(communityAllows($world->outsider['a'], 'view', $reaction))->toBeTrue()
        ->and(communityAllows($world->student['b'], 'view', $reaction))->toBeFalse()
        ->and(communityAllows($world->student['a'], 'delete', $reaction))->toBeFalse()
        ->and(communityAllows($world->outsider['a'], 'view', $option))->toBeTrue()
        ->and(communityAllows($world->student['b'], 'view', $option))->toBeFalse()
        ->and(communityAllows($world->owner['a'], 'update', $option))->toBeFalse();
});

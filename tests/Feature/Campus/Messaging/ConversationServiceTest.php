<?php

use App\Enums\ConversationType;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\User;
use App\Support\Messaging\BlockService;
use App\Support\Messaging\ConversationQuery;
use App\Support\Messaging\ConversationService;
use App\Support\Messaging\MessageService;
use App\Support\Messaging\MessagingAccess;
use App\Support\Messaging\MessagingException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Conversations (Phases 5-6 contract §6, ADR P56-D): starting 1:1 and group conversations under the messaging rules,
 * participants, leaving, clearing, blocks and unread counts.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->conversations = app(ConversationService::class);
    $this->messages = app(MessageService::class);
});

it('starts a 1:1 conversation once per pair and in the members’ institution', function (): void {
    $world = $this->world;

    $first = $this->conversations->startDirect($world->shared['a'], $world->teacher['a']);
    $again = $this->conversations->startDirect($world->teacher['a'], $world->shared['a']);

    expect($again->is($first))->toBeTrue()
        ->and($first->type)->toBe(ConversationType::Direct)
        ->and($first->institution_id)->toBe($world->a->id)
        ->and($first->direct_key)->toBe(Conversation::directKey($world->shared['a'], $world->teacher['a']))
        ->and($first->activeParticipants()->count())->toBe(2)
        ->and(Conversation::withoutInstitutionScope()->count())->toBe(1);
});

it('applies the messaging rules when a conversation starts', function (User $from, User $to, bool $allowed): void {
    if (! $allowed) {
        expect(fn () => $this->conversations->startDirect($from, $to))->toThrow(MessagingException::class);

        return;
    }

    expect($this->conversations->startDirect($from, $to))->toBeInstanceOf(Conversation::class);
})->with([
    'student → teacher sharing a space' => fn () => [test()->world->shared['a'], test()->world->teacher['a'], true],
    'student → open-inbox teacher' => fn () => [test()->world->alone['a'], test()->world->openTeacher['a'], true],
    'student → teacher without context' => fn () => [test()->world->alone['a'], test()->world->teacher['a'], false],
    'student → student without context' => fn () => [test()->world->alone['a'], test()->world->shared['a'], false],
    'student → student sharing a space' => fn () => [test()->world->shared['a'], test()->world->blocked['a'], true],
    'blocked student → teacher who blocked them' => fn () => [test()->world->blocked['a'], test()->world->teacher['a'], false],
    'teacher → member they blocked' => fn () => [test()->world->teacher['a'], test()->world->blocked['a'], false],
    'teacher → other institution' => fn () => [test()->world->teacher['a'], test()->world->alone['b'], false],
    'institution admin → other institution' => fn () => [test()->world->admin['a'], test()->world->teacher['b'], false],
    'national admin → anyone' => fn () => [test()->world->national, test()->world->alone['b'], true],
]);

it('refuses partners before any rule', function (): void {
    expect(fn () => $this->conversations->startDirect($this->world->partner, $this->world->teacher['a']))
        ->toThrow(AuthorizationException::class);
});

it('creates a group with an admin owner, checking every member and the size cap', function (): void {
    $world = $this->world;
    $group = $this->conversations->createGroup($world->teacher['a'], '  فريق   التشجير ', [$world->shared['a'], $world->alone['a'], $world->shared['a']]);

    expect($group->isGroup())->toBeTrue()
        ->and($group->title)->toBe('فريق التشجير')
        ->and($group->institution_id)->toBe($world->a->id)
        ->and($group->activeParticipants()->count())->toBe(3)
        ->and($group->participantFor($world->teacher['a'])->is_admin)->toBeTrue()
        ->and($group->participantFor($world->alone['a'])->is_admin)->toBeFalse();

    expect(fn () => $this->conversations->createGroup($world->teacher['a'], 'فريق', [$world->blocked['a']]))
        ->toThrow(MessagingException::class, __('messaging.errors.cannot_add', ['name' => $world->blocked['a']->display_name]));
    expect(fn () => $this->conversations->createGroup($world->alone['a'], 'فريق', [$world->teacher['a']]))
        ->toThrow(MessagingException::class);
    expect(fn () => $this->conversations->createGroup($world->teacher['a'], '   ', [$world->shared['a']]))
        ->toThrow(MessagingException::class, __('messaging.errors.title_required'));

    config(['asr.messaging.group_max_participants' => 3]);

    expect(fn () => $this->conversations->createGroup($world->teacher['a'], 'فريق', [$world->shared['a'], $world->alone['a'], $world->openTeacher['a']]))
        ->toThrow(MessagingException::class, __('messaging.errors.group_full', ['count' => 3]));
});

it('caps a group at 50 participants by default', function (): void {
    $world = $this->world;
    $members = User::factory()->forInstitution($world->a)->student()->count(50)->create();

    expect(fn () => $this->conversations->createGroup($world->teacher['a'], 'فريق كبير', $members))
        ->toThrow(MessagingException::class, __('messaging.errors.group_full', ['count' => 50]));

    expect($this->conversations->createGroup($world->teacher['a'], 'فريق كبير', $members->take(49))->activeParticipants()->count())->toBe(50);
});

it('lets group admins rename, add and remove, and nobody else', function (): void {
    $world = $this->world;
    $group = $this->conversations->createGroup($world->teacher['a'], 'فريق', [$world->shared['a']]);

    $this->conversations->rename($world->teacher['a'], $group, 'فريق الحملة');
    expect($group->refresh()->title)->toBe('فريق الحملة')
        ->and($this->conversations->addParticipants($world->teacher['a'], $group, [$world->alone['a'], $world->shared['a']]))->toBe(1);

    expect(fn () => $this->conversations->addParticipants($world->teacher['a'], $group, [$world->blocked['a']]))->toThrow(MessagingException::class)
        ->and(fn () => $this->conversations->rename($world->shared['a'], $group, 'x'))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->conversations->addParticipants($world->shared['a'], $group, [$world->openTeacher['a']]))->toThrow(AuthorizationException::class);

    $this->conversations->removeParticipant($world->teacher['a'], $group, $world->alone['a']);

    expect($group->participantFor($world->alone['a'])->isActive())->toBeFalse()
        ->and($world->alone['a']->can('view', $group->fresh()))->toBeFalse();
});

it('promotes the oldest member when the last admin leaves, and refuses leaving a 1:1', function (): void {
    $world = $this->world;
    $group = $this->conversations->createGroup($world->teacher['a'], 'فريق', [$world->shared['a']]);
    $this->travel(1)->minutes();
    $this->conversations->addParticipants($world->teacher['a'], $group, [$world->alone['a']]);

    $this->conversations->leave($world->teacher['a'], $group);

    expect($group->participantFor($world->teacher['a'])->isActive())->toBeFalse()
        ->and($group->participantFor($world->shared['a'])->is_admin)->toBeTrue()
        ->and($group->participantFor($world->alone['a'])->is_admin)->toBeFalse();

    $direct = $this->conversations->startDirect($world->shared['a'], $world->teacher['a']);

    expect(fn () => $this->conversations->leave($world->shared['a'], $direct))->toThrow(AuthorizationException::class);
});

it('hides earlier messages from a member who comes back to a group', function (): void {
    $world = $this->world;
    $group = $this->conversations->createGroup($world->teacher['a'], 'فريق', [$world->shared['a'], $world->alone['a']]);
    $this->conversations->leave($world->alone['a'], $group);
    $this->messages->send($world->teacher['a'], $group, 'رسالة أثناء الغياب');

    $this->conversations->addParticipants($world->teacher['a'], $group, [$world->alone['a']]);
    $later = $this->messages->send($world->teacher['a'], $group, 'رسالة بعد العودة');

    expect(app(ConversationQuery::class)->thread($world->alone['a'], $group)->pluck('id')->all())->toBe([$later->id]);
});

it('clears a conversation for one member only', function (): void {
    $world = $this->world;
    $direct = $this->conversations->startDirect($world->shared['a'], $world->teacher['a']);
    $this->messages->send($world->shared['a'], $direct, 'مرحبًا');
    $this->messages->send($world->teacher['a'], $direct, 'أهلًا');

    $this->conversations->clearForMe($world->shared['a'], $direct);
    $after = $this->messages->send($world->teacher['a'], $direct, 'جديد');

    $query = app(ConversationQuery::class);

    expect($query->thread($world->shared['a'], $direct)->pluck('id')->all())->toBe([$after->id])
        ->and($query->thread($world->teacher['a'], $direct))->toHaveCount(3)
        ->and($query->unreadCount($world->shared['a'], $direct))->toBe(1);
});

it('counts unread messages and conversations, and marks them read', function (): void {
    $world = $this->world;
    $query = app(ConversationQuery::class);
    $direct = $this->conversations->startDirect($world->teacher['a'], $world->shared['a']);
    $group = $this->conversations->createGroup($world->teacher['a'], 'فريق', [$world->shared['a']]);

    $this->messages->send($world->teacher['a'], $direct, 'الأولى');
    $this->messages->send($world->teacher['a'], $direct, 'الثانية');
    $deleted = $this->messages->send($world->teacher['a'], $group, 'محذوفة');
    $this->messages->deleteForEveryone($world->teacher['a'], $deleted);
    $this->messages->send($world->shared['a'], $group, 'رسالتي');

    expect($query->unreadCount($world->shared['a'], $direct))->toBe(2)
        ->and($query->unreadCount($world->shared['a'], $group))->toBe(0)
        ->and($query->unreadCount($world->teacher['a'], $direct))->toBe(0)
        ->and($query->unreadConversationCount($world->shared['a']))->toBe(1)
        ->and($query->unreadConversationCount($world->teacher['a']))->toBe(1);

    $this->conversations->markRead($world->shared['a'], $direct);

    expect($query->unreadCount($world->shared['a'], $direct))->toBe(0)
        ->and($query->unreadConversationCount($world->shared['a']))->toBe(0)
        ->and($query->inbox($world->shared['a'])->get()->pluck('unread_count')->map(fn ($count) => (int) $count)->all())->toBe([0, 0]);
});

it('lists the inbox by latest activity and searches titles and names', function (): void {
    $world = $this->world;
    $direct = $this->conversations->startDirect($world->teacher['a'], $world->shared['a']);
    $group = $this->conversations->createGroup($world->teacher['a'], 'فريق التشجير', [$world->shared['a']]);
    $this->travel(1)->minutes();
    $this->messages->send($world->teacher['a'], $direct, 'آخر رسالة');

    $query = app(ConversationQuery::class);

    expect($query->inbox($world->shared['a'])->pluck('conversations.id')->all())->toBe([$direct->id, $group->id])
        ->and($query->inbox($world->shared['a'], 'التشجير')->pluck('conversations.id')->all())->toBe([$group->id])
        ->and($query->inbox($world->shared['a'], $world->teacher['a']->name)->pluck('conversations.id')->all())->toContain($direct->id)
        ->and($query->inbox($world->alone['a'])->count())->toBe(0);
});

it('blocks both ways and unblocks', function (): void {
    $world = $this->world;
    $blocks = app(BlockService::class);
    $direct = $this->conversations->startDirect($world->shared['a'], $world->openTeacher['a']);

    $blocks->block($world->shared['a'], $world->openTeacher['a']);

    expect($world->shared['a']->can('send', $direct))->toBeFalse()
        ->and($world->openTeacher['a']->can('send', $direct))->toBeFalse()
        ->and(fn () => $this->messages->send($world->openTeacher['a'], $direct, 'مرحبًا'))->toThrow(AuthorizationException::class)
        ->and(app(MessagingAccess::class)->canStartWith($world->openTeacher['a'], $world->shared['a']))->toBeFalse()
        ->and($blocks->blockedBy($world->shared['a'])->pluck('id')->all())->toBe([$world->openTeacher['a']->id]);

    $blocks->unblock($world->shared['a'], $world->openTeacher['a']);

    expect($world->openTeacher['a']->can('send', $direct))->toBeTrue()
        ->and(fn () => $blocks->block($world->shared['a'], $world->shared['a']))->toThrow(MessagingException::class);
});

it('rate-limits new conversations', function (): void {
    $world = $this->world;
    config(['asr.messaging.limits.conversations_per_hour' => 1]);
    RateLimiter::clear('messaging:conversations:'.$world->teacher['a']->id);

    $this->conversations->startDirect($world->teacher['a'], $world->shared['a']);

    expect(fn () => $this->conversations->startDirect($world->teacher['a'], $world->alone['a']))
        ->toThrow(MessagingException::class);
    // Reopening an existing conversation is not a new one.
    expect($this->conversations->startDirect($world->teacher['a'], $world->shared['a']))->toBeInstanceOf(Conversation::class);
});

it('gives a national administrator’s conversation the member’s institution', function (): void {
    $world = $this->world;
    $direct = $this->conversations->startDirect($world->national, $world->alone['b']);
    $group = $this->conversations->createGroup($world->national, 'منسقو المؤسسات', [$world->admin['a'], $world->admin['b']]);

    expect($direct->institution_id)->toBe($world->b->id)
        ->and($group->institution_id)->toBeNull()
        ->and(ConversationParticipant::query()->where('conversation_id', $group->id)->count())->toBe(3)
        ->and($world->admin['a']->can('view', $group))->toBeTrue()
        ->and($world->admin['a']->can('view', $direct))->toBeFalse();
});

<?php

use App\Enums\InitiativeStatus;
use App\Enums\NotificationCategory;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\InitiativeSession;
use App\Models\InitiativeVolunteer;
use App\Models\Message;
use App\Models\MessageDeletion;
use App\Models\NotificationPreference;
use App\Models\UserBlock;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Child policies of the campus models (Phases 5-6 contract §5.3): own rows, rows read like their parent, and rows
 * written by services only.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
});

/**
 * @param  list<string>  $expected  labels of CampusWorld::everyone() allowed
 */
function expectCampusChildAllowedExactly(CampusWorld $world, string $ability, mixed $arguments, array $expected): void
{
    $allowed = [];

    foreach ($world->everyone() as $label => $user) {
        if (Gate::forUser($user)->allows($ability, $arguments)) {
            $allowed[] = $label;
        }
    }

    expect($allowed)->toEqualCanonicalizing($expected, "Ability [{$ability}]");
}

/**
 * @return list<string>
 */
function everyCampusLabel(CampusWorld $world): array
{
    return array_keys($world->everyone());
}

it('shows read receipts to their member and to whoever may see the read report', function (): void {
    $world = $this->world;
    $read = CurrentInstitution::instance()->runUnrestricted(function () use ($world): AnnouncementRead {
        $announcement = Announcement::factory()->forSpace($world->space['a'])->create(['author_id' => $world->teacher['a']->id]);

        return AnnouncementRead::query()->create([
            'announcement_id' => $announcement->id,
            'user_id' => $world->shared['a']->id,
            'read_at' => now(),
        ])->load('announcement');
    });

    expectCampusChildAllowedExactly($world, 'view', $read, ['shared.a', 'teacher.a', 'admin.a', 'national']);
    expectCampusChildAllowedExactly($world, 'viewAny', AnnouncementRead::class, everyCampusLabel($world));
    expectCampusChildAllowedExactly($world, 'create', AnnouncementRead::class, []);
    expectCampusChildAllowedExactly($world, 'update', $read, []);
    expectCampusChildAllowedExactly($world, 'delete', $read, []);
});

it('shows a "deleted for me" row to its member only', function (): void {
    $world = $this->world;
    $conversation = Conversation::factory()->direct($world->teacher['a'], $world->shared['a'])->create();
    $message = Message::factory()->create(['conversation_id' => $conversation->id, 'user_id' => $world->teacher['a']->id]);
    $deletion = MessageDeletion::query()->create(['message_id' => $message->id, 'user_id' => $world->shared['a']->id]);

    expectCampusChildAllowedExactly($world, 'view', $deletion, ['shared.a']);
    expectCampusChildAllowedExactly($world, 'viewAny', MessageDeletion::class, everyCampusLabel($world));
    expectCampusChildAllowedExactly($world, 'create', MessageDeletion::class, []);
    expectCampusChildAllowedExactly($world, 'update', $deletion, []);
    expectCampusChildAllowedExactly($world, 'delete', $deletion, []);
});

it('shows a block to its author only, not to the blocked member', function (): void {
    $world = $this->world;
    $block = UserBlock::query()->where('blocker_id', $world->teacher['a']->id)->where('blocked_id', $world->blocked['a']->id)->firstOrFail();

    expectCampusChildAllowedExactly($world, 'view', $block, ['teacher.a']);
    expectCampusChildAllowedExactly($world, 'viewAny', UserBlock::class, everyCampusLabel($world));
    expectCampusChildAllowedExactly($world, 'create', UserBlock::class, []);
    expectCampusChildAllowedExactly($world, 'update', $block, []);
    expectCampusChildAllowedExactly($world, 'delete', $block, []);
});

it('lets each member manage their own notification preferences only', function (): void {
    $world = $this->world;
    $preference = NotificationPreference::query()->create([
        'user_id' => $world->alone['a']->id,
        'category' => NotificationCategory::Events,
        'mail' => false,
    ]);

    expectCampusChildAllowedExactly($world, 'view', $preference, ['alone.a']);
    expectCampusChildAllowedExactly($world, 'update', $preference, ['alone.a']);
    expectCampusChildAllowedExactly($world, 'delete', $preference, ['alone.a']);
    expectCampusChildAllowedExactly($world, 'viewAny', NotificationPreference::class, everyCampusLabel($world));
    expectCampusChildAllowedExactly($world, 'create', NotificationPreference::class, everyCampusLabel($world));

    $world->alone['b']->forceFill(['status' => 'suspended'])->save();

    expect(Gate::forUser($world->alone['b'])->allows('create', NotificationPreference::class))->toBeFalse();
});

it('shows a participation row to its member only', function (): void {
    $world = $this->world;
    $conversation = Conversation::factory()->direct($world->teacher['a'], $world->shared['a'])->create();
    $participant = ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $world->shared['a']->id)->firstOrFail();

    expectCampusChildAllowedExactly($world, 'view', $participant, ['shared.a']);
    expectCampusChildAllowedExactly($world, 'viewAny', ConversationParticipant::class, everyCampusLabel($world));
    expectCampusChildAllowedExactly($world, 'create', ConversationParticipant::class, []);
    expectCampusChildAllowedExactly($world, 'update', $participant, []);
    expectCampusChildAllowedExactly($world, 'delete', $participant, []);
});

it('shows initiative sessions and volunteer rows like their initiative, and never writes them', function (): void {
    $world = $this->world;
    $initiative = $world->initiative['a'];
    [$session, $volunteer] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        InitiativeSession::factory()->create(['initiative_id' => $initiative->id])->load('initiative'),
        InitiativeVolunteer::query()->with('initiative')->where('initiative_id', $initiative->id)->where('user_id', $world->shared['a']->id)->firstOrFail(),
    ]);
    $readers = ['national', 'admin.a', 'teacher.a', 'openTeacher.a', 'shared.a', 'alone.a', 'blocked.a'];

    foreach ([$session, $volunteer] as $row) {
        expectCampusChildAllowedExactly($world, 'view', $row, $readers);
        expectCampusChildAllowedExactly($world, 'update', $row, []);
        expectCampusChildAllowedExactly($world, 'delete', $row, []);
    }

    foreach ([InitiativeSession::class, InitiativeVolunteer::class] as $model) {
        expectCampusChildAllowedExactly($world, 'viewAny', $model, everyCampusLabel($world));
        expectCampusChildAllowedExactly($world, 'create', $model, []);
    }

    CurrentInstitution::instance()->runUnrestricted(fn () => $initiative->update(['status' => InitiativeStatus::Draft]));
    $session->unsetRelation('initiative');
    $volunteer->unsetRelation('initiative');

    foreach ([$session, $volunteer] as $row) {
        expectCampusChildAllowedExactly($world, 'view', $row, ['national', 'admin.a', 'openTeacher.a']);
    }
});

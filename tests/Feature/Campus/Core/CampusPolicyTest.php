<?php

use App\Enums\EventStatus;
use App\Enums\HoursStatus;
use App\Enums\InitiativeStatus;
use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\InitiativeSession;
use App\Models\InitiativeVolunteer;
use App\Models\Message;
use App\Models\MessageDeletion;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Models\UserBlock;
use App\Models\VolunteerHour;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Policies of the campus models (Phases 5-6 contract §5.3): ability × role × ownership × institution.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
});

function campusAllows(User $user, string $ability, mixed $arguments): bool
{
    return Gate::forUser($user)->allows($ability, $arguments);
}

it('opens conversations to their active participants only', function (): void {
    $world = $this->world;
    $teacher = $world->teacher['a'];
    $student = $world->shared['a'];

    $direct = Conversation::factory()->direct($teacher, $student)->create();
    $group = Conversation::factory()->group($teacher, [$student, $world->blocked['a']])->create();
    $message = Message::factory()->create(['conversation_id' => $direct->id, 'user_id' => $teacher->id]);

    expect(campusAllows($student, 'view', $direct))->toBeTrue()
        ->and(campusAllows($world->admin['a'], 'view', $direct))->toBeFalse()
        ->and(campusAllows($world->national, 'view', $direct))->toBeFalse()
        ->and(campusAllows($student, 'send', $direct))->toBeTrue()
        ->and(campusAllows($teacher, 'manage', $group))->toBeTrue()
        ->and(campusAllows($student, 'manage', $group))->toBeFalse()
        ->and(campusAllows($student, 'leave', $group))->toBeTrue()
        ->and(campusAllows($student, 'leave', $direct))->toBeFalse()
        ->and(campusAllows($world->partner, 'viewAny', Conversation::class))->toBeFalse()
        ->and(campusAllows($student, 'view', $message))->toBeTrue()
        ->and(campusAllows($teacher, 'update', $message))->toBeTrue()
        ->and(campusAllows($student, 'update', $message))->toBeFalse()
        ->and(campusAllows($student, 'report', $message))->toBeTrue()
        ->and(campusAllows($teacher, 'report', $message))->toBeFalse()
        ->and(campusAllows($teacher, 'deleteForEveryone', $message))->toBeTrue()
        ->and(campusAllows($student, 'deleteForMe', $message))->toBeTrue()
        ->and(campusAllows($world->admin['a'], 'adminRemove', $message))->toBeTrue()
        ->and(campusAllows($world->admin['b'], 'adminRemove', $message))->toBeFalse()
        ->and(campusAllows($world->admin['a'], 'view', $message))->toBeFalse();

    // A block stops 1:1 writing; leaving ends access.
    $blockedChat = Conversation::factory()->direct($teacher, $world->blocked['a'])->create();
    ConversationParticipant::query()->where('conversation_id', $group->id)->where('user_id', $student->id)->update(['left_at' => now()]);

    expect(campusAllows($world->blocked['a'], 'send', $blockedChat))->toBeFalse()
        ->and(campusAllows($student, 'view', $group->fresh()))->toBeFalse()
        ->and(campusAllows($world->blocked['a'], 'send', $group))->toBeTrue();
});

it('lets teachers who moderate a space write announcements and administrators manage their institution\'s', function (): void {
    $world = $this->world;
    [$own, $national, $other] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        Announcement::factory()->forSpace($world->space['a'])->create(['author_id' => $world->teacher['a']->id]),
        Announcement::factory()->national()->create(['author_id' => $world->national->id]),
        Announcement::factory()->forInstitution($world->b)->create(),
    ]);

    expect(campusAllows($world->teacher['a'], 'create', Announcement::class))->toBeTrue()
        ->and(campusAllows($world->openTeacher['a'], 'create', Announcement::class))->toBeFalse()
        ->and(campusAllows($world->alone['a'], 'create', Announcement::class))->toBeFalse()
        ->and(campusAllows($world->admin['a'], 'create', Announcement::class))->toBeTrue()
        ->and(campusAllows($world->teacher['a'], 'update', $own))->toBeTrue()
        ->and(campusAllows($world->openTeacher['a'], 'update', $own))->toBeFalse()
        ->and(campusAllows($world->admin['a'], 'update', $own))->toBeTrue()
        ->and(campusAllows($world->admin['a'], 'update', $national))->toBeFalse()
        ->and(campusAllows($world->admin['a'], 'view', $national))->toBeTrue()
        ->and(campusAllows($world->national, 'update', $national))->toBeTrue()
        ->and(campusAllows($world->admin['a'], 'view', $other))->toBeFalse()
        ->and(campusAllows($world->shared['a'], 'view', $own))->toBeTrue()
        ->and(campusAllows($world->alone['a'], 'view', $own))->toBeFalse()
        ->and(campusAllows($world->alone['b'], 'view', $national))->toBeTrue()
        ->and(campusAllows($world->shared['a'], 'acknowledge', $own))->toBeFalse()
        ->and(campusAllows($world->teacher['a'], 'viewReadReport', $own))->toBeTrue()
        ->and(campusAllows($world->shared['a'], 'viewReadReport', $own))->toBeFalse();

    $own->update(['requires_acknowledgement' => true]);
    expect(campusAllows($world->shared['a'], 'acknowledge', $own))->toBeTrue();
});

it('lets organisers manage their events and participants register', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $draft = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()->organisedBy($world->openTeacher['a'])->create());

    expect(campusAllows($world->teacher['a'], 'update', $event))->toBeTrue()
        ->and(campusAllows($world->openTeacher['a'], 'update', $event))->toBeFalse()
        ->and(campusAllows($world->admin['a'], 'update', $event))->toBeTrue()
        ->and(campusAllows($world->admin['b'], 'update', $event))->toBeFalse()
        ->and(campusAllows($world->national, 'update', $event))->toBeTrue()
        ->and(campusAllows($world->teacher['a'], 'checkIn', $event))->toBeTrue()
        ->and(campusAllows($world->teacher['a'], 'checkIn', $draft))->toBeFalse()
        ->and(campusAllows($world->alone['a'], 'view', $event))->toBeTrue()
        ->and(campusAllows($world->alone['a'], 'view', $draft))->toBeFalse()
        ->and(campusAllows($world->alone['b'], 'view', $event))->toBeFalse()
        ->and(campusAllows($world->alone['a'], 'register', $event))->toBeTrue()
        ->and(campusAllows($world->teacher['a'], 'register', $event))->toBeFalse()
        ->and(campusAllows($world->alone['b'], 'register', $event))->toBeFalse()
        ->and(campusAllows($world->partner, 'register', $event))->toBeFalse()
        ->and(campusAllows($world->shared['a'], 'cancelRegistration', $event))->toBeTrue()
        ->and(campusAllows($world->alone['a'], 'cancelRegistration', $event))->toBeFalse()
        ->and(campusAllows($world->shared['a'], 'view', $world->registration['a']))->toBeTrue()
        ->and(campusAllows($world->teacher['a'], 'view', $world->registration['a']))->toBeTrue()
        ->and(campusAllows($world->alone['a'], 'view', $world->registration['a']))->toBeFalse()
        ->and(campusAllows($world->teacher['a'], 'create', Event::class))->toBeTrue()
        ->and(campusAllows($world->alone['a'], 'create', Event::class))->toBeFalse()
        ->and(campusAllows($world->teacher['a'], 'restore', $event))->toBeFalse();

    $event->update(['status' => EventStatus::Cancelled]);
    expect(campusAllows($world->shared['a'], 'view', $event))->toBeTrue()
        ->and(campusAllows($world->alone['a'], 'view', $event))->toBeFalse();
});

it('lets supervisors review hours and volunteers sign up, withdraw and log hours', function (): void {
    $world = $this->world;
    $initiative = $world->initiative['a'];
    [$pending, $approved] = CurrentInstitution::instance()->runUnrestricted(fn (): array => [
        VolunteerHour::factory()->create(['initiative_id' => $initiative->id, 'user_id' => $world->shared['a']->id]),
        VolunteerHour::factory()->approved()->create(['initiative_id' => $initiative->id, 'user_id' => $world->shared['a']->id]),
    ]);

    expect(campusAllows($world->alone['a'], 'signUp', $initiative))->toBeTrue()
        ->and(campusAllows($world->shared['a'], 'signUp', $initiative))->toBeFalse()
        ->and(campusAllows($world->openTeacher['a'], 'signUp', $initiative))->toBeFalse()
        ->and(campusAllows($world->alone['b'], 'signUp', $initiative))->toBeFalse()
        ->and(campusAllows($world->shared['a'], 'withdraw', $initiative))->toBeTrue()
        ->and(campusAllows($world->shared['a'], 'logHours', $initiative))->toBeTrue()
        ->and(campusAllows($world->alone['a'], 'logHours', $initiative))->toBeFalse()
        ->and(campusAllows($world->openTeacher['a'], 'reviewHours', $initiative))->toBeTrue()
        ->and(campusAllows($world->teacher['a'], 'reviewHours', $initiative))->toBeFalse()
        ->and(campusAllows($world->openTeacher['a'], 'review', $pending))->toBeTrue()
        ->and(campusAllows($world->openTeacher['a'], 'review', $approved))->toBeFalse()
        ->and(campusAllows($world->shared['a'], 'review', $pending))->toBeFalse()
        ->and(campusAllows($world->shared['a'], 'update', $pending))->toBeTrue()
        ->and(campusAllows($world->shared['a'], 'update', $approved))->toBeFalse()
        ->and(campusAllows($world->alone['a'], 'view', $pending))->toBeFalse()
        ->and(campusAllows($world->admin['a'], 'review', $pending))->toBeTrue()
        ->and(campusAllows($world->admin['b'], 'review', $pending))->toBeFalse();

    $initiative->update(['status' => InitiativeStatus::Draft]);
    expect(campusAllows($world->alone['a'], 'view', $initiative->fresh()))->toBeFalse()
        ->and(campusAllows($world->openTeacher['a'], 'view', $initiative->fresh()))->toBeTrue()
        ->and(HoursStatus::Approved->getColor())->toBe('success');
});

it('registers a policy for every campus model', function (): void {
    foreach ([
        Conversation::class, ConversationParticipant::class, Message::class, MessageDeletion::class,
        UserBlock::class, NotificationPreference::class, Announcement::class,
        AnnouncementRead::class, Event::class, EventRegistration::class, Initiative::class,
        InitiativeSession::class, InitiativeVolunteer::class, VolunteerHour::class,
    ] as $model) {
        expect(Gate::getPolicyFor($model))->not->toBeNull($model);
    }
});

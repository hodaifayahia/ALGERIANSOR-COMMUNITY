<?php

use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\CalendarEntryKind;
use App\Enums\ConversationType;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\EventType;
use App\Enums\HoursStatus;
use App\Enums\InitiativeStatus;
use App\Enums\NotificationCategory;
use App\Enums\RegistrationStatus;
use App\Enums\VolunteerStatus;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\Message;
use App\Models\MessageDeletion;
use App\Models\VolunteerHour;
use App\Settings\MessagingSettings;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Schema, enums, settings and models of messaging, announcements, events and volunteering (Phases 5-6 contract §2–§4).
 */

it('creates the campus tables', function (): void {
    expect(Schema::hasColumns('conversations', ['uuid', 'institution_id', 'type', 'title', 'created_by', 'direct_key', 'last_message_at']))->toBeTrue()
        ->and(Schema::hasColumns('conversation_participants', ['conversation_id', 'user_id', 'is_admin', 'joined_at', 'left_at', 'last_read_message_id', 'cleared_before_id']))->toBeTrue()
        ->and(Schema::hasColumns('messages', ['uuid', 'institution_id', 'conversation_id', 'user_id', 'body', 'edited_at', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('message_deletions', ['message_id', 'user_id', 'created_at']))->toBeTrue()
        ->and(Schema::hasColumns('user_blocks', ['blocker_id', 'blocked_id', 'created_at']))->toBeTrue()
        ->and(Schema::hasColumns('notification_preferences', ['user_id', 'category', 'mail']))->toBeTrue()
        ->and(Schema::hasColumn('user_profiles', 'open_inbox'))->toBeTrue()
        ->and(Schema::hasColumns('announcements', ['uuid', 'institution_id', 'author_id', 'title', 'body', 'priority', 'audience', 'audience_roles', 'audience_levels', 'faculty_id', 'department_id', 'space_id', 'requires_acknowledgement', 'publish_at', 'expires_at', 'notified_at', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('announcement_reads', ['announcement_id', 'user_id', 'read_at', 'acknowledged_at']))->toBeTrue()
        ->and(Schema::hasColumns('events', ['uuid', 'institution_id', 'organizer_id', 'space_id', 'title', 'description', 'type', 'format', 'location', 'online_url', 'starts_at', 'ends_at', 'registration_deadline', 'capacity', 'waitlist_enabled', 'is_public', 'status', 'reminder_sent_at', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('event_registrations', ['uuid', 'event_id', 'user_id', 'status', 'ticket_code', 'checked_in_at', 'checked_in_by', 'cancelled_at']))->toBeTrue()
        ->and(Schema::hasColumns('initiatives', ['uuid', 'institution_id', 'supervisor_id', 'title', 'description', 'location', 'starts_on', 'ends_on', 'slots', 'status', 'deleted_at']))->toBeTrue()
        ->and(Schema::hasColumns('cause_initiative', ['cause_id', 'initiative_id']))->toBeTrue()
        ->and(Schema::hasColumns('initiative_sessions', ['initiative_id', 'title', 'starts_at', 'ends_at', 'location']))->toBeTrue()
        ->and(Schema::hasColumns('initiative_volunteers', ['initiative_id', 'user_id', 'status', 'joined_at', 'removed_by']))->toBeTrue()
        ->and(Schema::hasColumns('volunteer_hours', ['uuid', 'institution_id', 'initiative_id', 'user_id', 'initiative_session_id', 'worked_on', 'hours', 'description', 'status', 'reviewed_by', 'reviewed_at', 'review_note']))->toBeTrue();
});

it('labels every new enum case in the three languages and keeps the category rules', function (): void {
    $enums = [
        ConversationType::class, NotificationCategory::class, AnnouncementPriority::class,
        AnnouncementAudience::class, EventFormat::class, EventType::class, EventStatus::class,
        RegistrationStatus::class, InitiativeStatus::class, VolunteerStatus::class,
        HoursStatus::class, CalendarEntryKind::class,
    ];

    foreach ($enums as $enum) {
        foreach ($enum::cases() as $case) {
            foreach (['ar', 'fr', 'en'] as $locale) {
                expect(Lang::has('enums.'.$enum::translationGroup().'.'.$case->value, $locale, false))->toBeTrue("{$enum}::{$case->name} ({$locale})");
            }
        }
    }

    expect(NotificationCategory::Community->mailDefault())->toBeFalse()
        ->and(NotificationCategory::Events->mailDefault())->toBeTrue()
        ->and(NotificationCategory::Account->mailLocked())->toBeTrue()
        ->and(AnnouncementPriority::Urgent->forcesMail())->toBeTrue()
        ->and(EventFormat::Hybrid->needsLink())->toBeTrue()
        ->and(EventFormat::Online->needsLocation())->toBeFalse()
        ->and(InitiativeStatus::Closed->acceptsHours())->toBeTrue()
        ->and(InitiativeStatus::Closed->acceptsVolunteers())->toBeFalse()
        ->and(MessagingSettings::attachmentMaxKb())->toBe(5120)
        ->and(MessagingSettings::studentsCanMessageStudents())->toBeTrue();
});

it('keys direct conversations by pair and copies institutions to messages and hours', function (): void {
    $world = CampusWorld::create();

    expect(Conversation::directKey($world->teacher['a'], $world->alone['a']))
        ->toBe(Conversation::directKey($world->alone['a'], $world->teacher['a']))
        ->toBe(min($world->teacher['a']->id, $world->alone['a']->id).':'.max($world->teacher['a']->id, $world->alone['a']->id));

    CurrentInstitution::instance()->runUnrestricted(function () use ($world): void {
        $conversation = Conversation::factory()->direct($world->teacher['b'], $world->alone['b'])->create();
        $message = Message::factory()->create(['conversation_id' => $conversation->id, 'user_id' => $world->teacher['b']->id]);
        $hour = VolunteerHour::factory()->create(['initiative_id' => $world->initiative['b']->id, 'user_id' => $world->shared['b']->id]);

        expect($message->institution_id)->toBe($world->b->id)
            ->and($hour->institution_id)->toBe($world->b->id)
            ->and(fn () => Conversation::factory()->direct($world->alone['b'], $world->teacher['b'])->create())->toThrow(QueryException::class);
    });
});

it('hides messages deleted for the member or cleared from their view', function (): void {
    $world = CampusWorld::create();
    $teacher = $world->teacher['a'];
    $student = $world->alone['a'];

    $conversation = Conversation::factory()->direct($teacher, $student)->create();
    $messages = Message::factory()->count(3)->sequence(fn ($sequence) => ['body' => 'رسالة '.$sequence->index])
        ->create(['conversation_id' => $conversation->id, 'user_id' => $teacher->id]);

    MessageDeletion::query()->create(['message_id' => $messages[2]->id, 'user_id' => $student->id]);
    ConversationParticipant::query()->where('conversation_id', $conversation->id)->where('user_id', $student->id)
        ->update(['cleared_before_id' => $messages[0]->id]);

    expect(Message::query()->visibleTo($student)->pluck('id')->all())->toBe([$messages[1]->id])
        ->and(Message::query()->visibleTo($teacher)->count())->toBe(3)
        ->and($conversation->participantFor($student)?->isActive())->toBeTrue()
        ->and($conversation->load('users')->displayTitleFor($student))->toBe($teacher->display_name);

    $messages[0]->update(['body' => "<b>سطر</b>\nثانٍ"]);
    expect($messages[0]->safeBody())->toBe('&lt;b&gt;سطر&lt;/b&gt;<br>'."\n".'ثانٍ')
        ->and($messages[0]->isEditableBy($teacher))->toBeTrue()
        ->and($messages[0]->isEditableBy($student))->toBeFalse();

    $messages[0]->delete();
    expect($messages[0]->safeBody())->toBe(e(__('messaging.deleted_message')))
        ->and($messages[0]->isEditableBy($teacher))->toBeFalse();
});

it('gives each registration a unique ticket code and computes seats', function (): void {
    $world = CampusWorld::create();
    $event = $world->event['a'];

    expect($world->registration['a']->ticket_code)->toHaveLength(32)
        ->and($event->seatsLeft())->toBe(9)
        ->and($event->isFull())->toBeFalse()
        ->and($event->registrationOpen())->toBeTrue()
        ->and($event->hasEnded())->toBeFalse();

    $full = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()->published()->full()->create());
    $past = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()->published()->past()->create());

    expect($full->isFull())->toBeTrue()
        ->and($full->seatsLeft())->toBe(0)
        ->and($past->registrationOpen())->toBeFalse()
        ->and($past->hasEnded())->toBeTrue()
        ->and(Event::withoutInstitutionScope()->published()->upcoming()->pluck('id')->all())->not->toContain($past->id)
        ->and(EventRegistration::query()->distinct()->count('ticket_code'))->toBe(EventRegistration::query()->count())
        ->and($world->initiative['a']->slotsLeft())->toBeNull();

    $world->initiative['a']->update(['slots' => 3]);
    expect($world->initiative['a']->fresh()?->slotsLeft())->toBe(2);
});

it('keeps each institution\'s campus records out of another institution\'s view', function (): void {
    $world = CampusWorld::create();

    CurrentInstitution::instance()->restrictTo($world->a->id);

    expect(Event::query()->pluck('id')->all())->toBe([$world->event['a']->id])
        ->and(Initiative::query()->pluck('id')->all())->toBe([$world->initiative['a']->id]);
});

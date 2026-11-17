<?php

use App\Actions\Account\PurgeDeletedAccount;
use App\Enums\AnnouncementAudience;
use App\Enums\AnnouncementPriority;
use App\Enums\CalendarEntryKind;
use App\Enums\HoursStatus;
use App\Enums\NotificationCategory;
use App\Enums\RegistrationStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\ContentReport;
use App\Models\Event;
use App\Models\Message;
use App\Models\User;
use App\Notifications\Announcements\AnnouncementPublished;
use App\Notifications\Events\EventRegistrationConfirmed;
use App\Notifications\Events\WaitlistPromoted;
use App\Notifications\Volunteering\VolunteerHoursReviewed;
use App\Notifications\Volunteering\VolunteerHoursSubmitted;
use App\Support\Announcements\AnnouncementService;
use App\Support\Announcements\AnnouncementTargeting;
use App\Support\Calendar\CalendarEntry;
use App\Support\Calendar\CalendarFeed;
use App\Support\Events\EventsException;
use App\Support\Events\RegistrationService;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Messaging\ConversationQuery;
use App\Support\Messaging\ConversationService;
use App\Support\Messaging\MessageService;
use App\Support\Messaging\MessagingException;
use App\Support\Notifications\NotificationPreferences;
use App\Support\Volunteering\InitiativeService;
use App\Support\Volunteering\VolunteerHoursService;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event as EventBus;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\artisan;
use function Pest\Laravel\get;

/*
 * Cross-track campus journeys (Phases 5-6 contract §13, integrator): messaging with the report queue, announcement
 * dispatch and acknowledgement, the event waiting list with check-in and export, volunteer hours with the calendar, and
 * the mail preference, through the real services and the real (synchronous) notification channels.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->sent = [];

    EventBus::listen(NotificationSent::class, function (NotificationSent $sent): void {
        $this->sent[] = [$sent->notification::class, $sent->notifiable->getKey(), $sent->channel];
    });
});

/**
 * Channels a notification class reached for one member.
 *
 * @param  list<array{0: string, 1: int, 2: string}>  $sent
 * @return list<string>
 */
function campusJourneyChannels(array $sent, string $class, User $user): array
{
    $channels = array_values(array_map(
        fn (array $row): string => $row[2],
        array_filter($sent, fn (array $row): bool => $row[0] === $class && $row[1] === $user->getKey()),
    ));
    sort($channels);

    return $channels;
}

function campusJourneyDatabaseCount(User $user, string $class): int
{
    return $user->notifications()->where('type', $class)->count();
}

it('lets a student and a teacher talk, report a message and have the institution remove it', function (): void {
    $world = $this->world;
    $student = $world->shared['a'];
    $teacher = $world->teacher['a'];

    actingAs($student);
    $conversation = app(ConversationService::class)->startDirect($student, $teacher);
    app(MessageService::class)->send($student, $conversation, 'السلام عليكم أستاذ');

    actingAs($teacher);
    $offending = app(MessageService::class)->send($teacher, $conversation, 'رسالة مسيئة');

    expect(app(ConversationQuery::class)->unreadConversationCount($student))->toBe(1)
        ->and($conversation->institution_id)->toBe($world->a->id);

    actingAs($student);
    app(ConversationService::class)->markRead($student, $conversation);
    app(ConversationQuery::class)->forgetUnread($student);
    $report = app(MessageService::class)->report($student, $offending, ReportReason::Harassment, 'لهجة غير لائقة');

    expect(app(ConversationQuery::class)->unreadConversationCount($student))->toBe(0)
        ->and($report->institution_id)->toBe($world->a->id)
        ->and($world->admin['a']->can('view', $report))->toBeTrue()
        ->and($world->admin['b']->can('view', $report))->toBeFalse()
        ->and(fn () => app(MessageService::class)->adminRemove($world->admin['b'], $offending))->toThrow(AuthorizationException::class);

    app(MessageService::class)->adminRemove($world->admin['a'], $offending, 'مخالفة لقواعد السلوك');

    $thread = app(ConversationQuery::class)->thread($student, $conversation->refresh());

    expect(ContentReport::withoutInstitutionScope()->find($report->id)->status)->toBe(ReportStatus::Actioned)
        ->and($thread->pluck('body')->all())->not->toContain('رسالة مسيئة')
        ->and(Message::withoutInstitutionScope()->withTrashed()->find($offending->id)->trashed())->toBeTrue();

    // The block and the institution boundary still hold for new conversations.
    expect(fn () => app(ConversationService::class)->startDirect($world->blocked['a'], $teacher))->toThrow(MessagingException::class)
        ->and(fn () => app(ConversationService::class)->startDirect($student, $world->shared['b']))->toThrow(MessagingException::class);
});

it('dispatches an urgent announcement to its institution only and collects acknowledgements', function (): void {
    $world = $this->world;

    actingAs($world->admin['a']);
    $announcement = app(AnnouncementService::class)->create($world->admin['a'], [
        'title' => 'تعليق الدروس يوم الخميس',
        'body' => '<p>تُعلَّق الدروس بسبب الأحوال الجوية.</p>',
        'priority' => AnnouncementPriority::Urgent->value,
        'audience' => AnnouncementAudience::All->value,
        'requires_acknowledgement' => true,
    ]);

    artisan('announcements:dispatch')->assertSuccessful();

    $student = $world->shared['a'];
    $notification = $student->notifications()->where('type', AnnouncementPublished::class)->sole();

    expect($notification->data['viewData']['category'])->toBe(NotificationCategory::Announcements->value)
        ->and(campusJourneyChannels($this->sent, AnnouncementPublished::class, $student))->toBe(['database', 'mail'])
        ->and(campusJourneyDatabaseCount($world->shared['b'], AnnouncementPublished::class))->toBe(0)
        ->and(campusJourneyDatabaseCount($world->admin['a'], AnnouncementPublished::class))->toBe(0)
        ->and(app(AnnouncementTargeting::class)->visibleTo($world->shared['b'])->pluck('id')->all())->not->toContain($announcement->id);

    actingAs($student);
    app(AnnouncementService::class)->markRead($student, $announcement);
    app(AnnouncementService::class)->acknowledge($student, $announcement);

    $summary = app(AnnouncementService::class)->readSummary($announcement->refresh());
    $pending = app(AnnouncementService::class)->pendingAcknowledgementQuery($announcement)->pluck('users.id')->all();

    expect($summary['read'])->toBe(1)
        ->and($summary['acknowledged'])->toBe(1)
        ->and($summary['audience'])->toBeGreaterThan(1)
        ->and($pending)->not->toContain($student->id)
        ->and($pending)->toContain($world->alone['a']->id)
        ->and(fn () => app(AnnouncementService::class)->acknowledge($world->shared['b'], $announcement))->toThrow(AuthorizationException::class);
});

it('fills an event, promotes the waiting list, checks the ticket in and exports the attendance', function (): void {
    $world = $this->world;
    $organiser = $world->teacher['a'];
    $event = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()
        ->organisedBy($organiser)->published()->withCapacity(1)
        ->create(['waitlist_enabled' => true, 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2)]));
    $registrations = app(RegistrationService::class);

    actingAs($world->alone['a']);
    expect($registrations->register($world->alone['a'], $event)->status)->toBe(RegistrationStatus::Registered);

    actingAs($world->blocked['a']);
    $waitlisted = $registrations->register($world->blocked['a'], $event);
    expect($waitlisted->status)->toBe(RegistrationStatus::Waitlisted);

    actingAs($world->alone['a']);
    $registrations->cancel($world->alone['a'], $event);

    expect($waitlisted->refresh()->status)->toBe(RegistrationStatus::Registered)
        ->and(campusJourneyDatabaseCount($world->blocked['a'], WaitlistPromoted::class))->toBe(1);

    actingAs($organiser);
    $checked = $registrations->checkIn($organiser, $event, $waitlisted->ticket_code);

    expect($checked->checked_in_at)->not->toBeNull()
        ->and(fn () => $registrations->checkIn($organiser, $event, $waitlisted->ticket_code))->toThrow(EventsException::class);

    $csv = get(route('events.attendance', $event->uuid))->assertOk()->streamedContent();

    expect($csv)->toStartWith("\u{FEFF}")
        ->and($csv)->toContain($world->blocked['a']->email)
        ->and($csv)->toContain($world->alone['a']->email)
        ->and($csv)->not->toContain($world->shared['a']->email);

    actingAs($world->teacher['b']);
    get(route('events.attendance', $event->uuid))->assertNotFound();

    actingAs($world->openTeacher['a']);
    get(route('events.attendance', $event->uuid))->assertForbidden();

    $calendar = app(CalendarFeed::class)->entriesFor($world->blocked['a'], CarbonImmutable::now(), CarbonImmutable::now()->addWeek());

    expect($calendar->contains(fn (CalendarEntry $entry): bool => $entry->kind === CalendarEntryKind::RegisteredEvent && $entry->title === $event->title))->toBeTrue();
});

it('logs volunteer hours, has the supervisor approve them and shows the session in the calendar', function (): void {
    $world = $this->world;
    $volunteer = $world->shared['a'];
    $supervisor = $world->openTeacher['a'];
    $initiative = $world->initiative['a'];
    $start = CarbonImmutable::now()->addDay()->setTime(9, 0);

    actingAs($supervisor);
    $initiative->update(['starts_on' => now()->subMonth()->toDateString(), 'ends_on' => now()->addMonth()->toDateString()]);
    app(InitiativeService::class)->addSession($supervisor, $initiative->refresh(), [
        'title' => 'حملة تشجير الحرم',
        'starts_at' => $start->toDateTimeString(),
        'ends_at' => $start->addHours(3)->toDateTimeString(),
    ]);

    actingAs($volunteer);
    $hour = app(VolunteerHoursService::class)->log($volunteer, $initiative, [
        'worked_on' => now()->toDateString(),
        'hours' => '3.5',
        'description' => 'تنظيف ممرات الواحة.',
    ]);

    expect(campusJourneyDatabaseCount($supervisor, VolunteerHoursSubmitted::class))->toBe(1)
        ->and(app(VolunteerHoursService::class)->approvedTotal($volunteer))->toBe(0.0)
        ->and(fn () => app(VolunteerHoursService::class)->approve($world->openTeacher['b'], $hour))->toThrow(AuthorizationException::class);

    actingAs($supervisor);
    app(VolunteerHoursService::class)->approve($supervisor, $hour);

    expect($hour->refresh()->status)->toBe(HoursStatus::Approved)
        ->and(campusJourneyDatabaseCount($volunteer, VolunteerHoursReviewed::class))->toBe(1)
        ->and(app(VolunteerHoursService::class)->approvedTotal($volunteer))->toBe(3.5)
        ->and(app(VolunteerHoursService::class)->approvedTotal($world->shared['b']))->toBe(0.0);

    $titles = fn (User $user) => app(CalendarFeed::class)->entriesFor($user, CarbonImmutable::now(), CarbonImmutable::now()->addWeek())
        ->filter(fn (CalendarEntry $entry): bool => $entry->kind === CalendarEntryKind::InitiativeSession)
        ->map(fn (CalendarEntry $entry): string => $entry->title)
        ->all();

    expect(implode(' ', $titles($volunteer)))->toContain('حملة تشجير الحرم')
        ->and(implode(' ', $titles($supervisor)))->toContain('حملة تشجير الحرم')
        ->and($titles($world->alone['a']))->toBeEmpty()
        ->and($titles($world->shared['b']))->toBeEmpty();
});

it('keeps notifications in the bell only once a member turns the e-mail off', function (): void {
    $world = $this->world;
    $event = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()
        ->organisedBy($world->teacher['a'])->published()->withCapacity(5)
        ->create(['starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2)]));

    app(NotificationPreferences::class)->set($world->alone['a'], NotificationCategory::Events, false);

    actingAs($world->alone['a']);
    app(RegistrationService::class)->register($world->alone['a'], $event);

    actingAs($world->blocked['a']);
    app(RegistrationService::class)->register($world->blocked['a'], $event);

    expect(campusJourneyChannels($this->sent, EventRegistrationConfirmed::class, $world->alone['a']))->toBe(['database'])
        ->and(campusJourneyChannels($this->sent, EventRegistrationConfirmed::class, $world->blocked['a']))->toBe(['database', 'mail'])
        ->and(campusJourneyDatabaseCount($world->alone['a'], EventRegistrationConfirmed::class))->toBe(1);
});

it('erases a purged member’s campus traces and keeps what others own', function (): void {
    $world = $this->world;
    $member = $world->shared['a'];

    actingAs($member);
    $conversation = app(ConversationService::class)->startDirect($member, $world->teacher['a']);
    app(MessageService::class)->send($member, $conversation, 'رسالة ستُمحى');
    app(VolunteerHoursService::class)->log($member, $world->initiative['a'], [
        'worked_on' => now()->toDateString(),
        'hours' => '2',
        'description' => 'مساعدة في التنظيم.',
    ]);

    expect(campusJourneyDatabaseCount($world->openTeacher['a'], VolunteerHoursSubmitted::class))->toBe(1);

    $member->delete();
    app(PurgeDeletedAccount::class)->handle($member);

    expect(Message::withoutInstitutionScope()->withTrashed()->where('user_id', $member->id)->exists())->toBeFalse()
        ->and($world->registration['a']->newQuery()->withoutGlobalScopes()->where('user_id', $member->id)->exists())->toBeFalse()
        ->and(campusJourneyDatabaseCount($world->openTeacher['a'], VolunteerHoursSubmitted::class))->toBe(0)
        ->and($world->event['a']->newQuery()->withoutGlobalScopes()->whereKey($world->event['a']->id)->exists())->toBeTrue();
});

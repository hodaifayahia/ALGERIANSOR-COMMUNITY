<?php

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Filament\Shared\Pages\Events\EventCheckIn;
use App\Filament\Shared\Pages\Events\Events;
use App\Filament\Shared\Pages\Events\ViewEvent;
use App\Filament\Shared\Resources\Events\Pages\CreateEvent;
use App\Filament\Shared\Resources\Events\Pages\EditEvent;
use App\Filament\Shared\Resources\Events\Pages\ListEvents;
use App\Filament\Shared\Resources\Events\RelationManagers\RegistrationsRelationManager;
use App\Filament\Shared\Widgets\UpcomingEvents;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Support\Events\EventTicketQr;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The events pages (Phases 5-6 contract §8.1), EventResource with its registrations (§8.2), the dashboard widget
 * (§8.3) and the check-in and attendance routes (§8.4): interactions, authorisation and isolation.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
});

function eventsSignIn(string $panel, User $user): void
{
    actingAs($user);
    Filament::setCurrentPanel($panel);
}

describe('member pages', function (): void {
    it('lists upcoming, own and past events', function (): void {
        $world = $this->world;
        $past = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()->organisedBy($world->teacher['a'])->published()->past()->create(['title' => 'لقاء سابق']));
        EventRegistration::factory()->create(['event_id' => $past->id, 'user_id' => $world->shared['a']->id]);
        CurrentInstitution::instance()->runUnrestricted(function () use ($world): void {
            $world->event['a']->update(['title' => 'فعالية المؤسسة أ']);
            $world->event['b']->update(['title' => 'فعالية المؤسسة ب']);
        });
        eventsSignIn('student', $world->shared['a']);

        Livewire::test(Events::class)
            ->assertSee($world->event['a']->title)
            ->assertDontSee($world->event['b']->title)
            ->assertDontSee('لقاء سابق')
            ->set('tab', 'mine')
            ->assertSee($world->event['a']->title)
            ->set('tab', 'past')
            ->assertSee('لقاء سابق')
            ->assertDontSee($world->event['a']->title);

        eventsSignIn('student', $world->alone['a']);
        Livewire::test(Events::class)->set('tab', 'mine')->assertSee(__('events.page.empty.mine'));
    });

    it('registers, shows the ticket and cancels from the event page', function (): void {
        $world = $this->world;
        $event = $world->event['a'];
        eventsSignIn('student', $world->alone['a']);

        Livewire::test(ViewEvent::class, ['event' => $event])
            ->assertActionHidden('cancelRegistration')
            ->callAction('register')
            ->assertNotified(__('events.toasts.registered'))
            ->assertSee(__('events.view.ticket'))
            ->assertSee(EventRegistration::query()->where('user_id', $world->alone['a']->id)->value('ticket_code'))
            ->assertActionHidden('register')
            ->callAction('cancelRegistration')
            ->assertNotified(__('events.toasts.registration_cancelled'));

        expect(EventRegistration::query()->where('user_id', $world->alone['a']->id)->value('status'))->toBe(RegistrationStatus::Cancelled);
    });

    it('offers the waiting list on a full event and hides registration from the organiser', function (): void {
        $world = $this->world;
        $event = $world->event['a'];
        $event->update(['capacity' => 1]);
        eventsSignIn('student', $world->alone['a']);

        Livewire::test(ViewEvent::class, ['event' => $event])
            ->assertActionHasLabel('register', __('events.actions.join_waitlist'))
            ->callAction('register')
            ->assertNotified(__('events.toasts.waitlisted'))
            ->assertSee(__('events.view.waitlist_position', ['position' => 1]));

        eventsSignIn('teacher', $world->teacher['a']);
        Livewire::test(ViewEvent::class, ['event' => $event])
            ->assertActionHidden('register')
            ->assertSee(__('events.view.organiser'))
            ->assertSee(route('events.attendance', $event->uuid), false);
    });

    it('answers 404 for another institution and hides drafts from members', function (): void {
        $world = $this->world;
        $draft = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()->organisedBy($world->teacher['a'])->create());

        actingAs($world->alone['a']);
        get(ViewEvent::getUrl(['event' => $world->event['a']->uuid], panel: 'student'))->assertOk();
        get(ViewEvent::getUrl(['event' => $world->event['b']->uuid], panel: 'student'))->assertNotFound();
        get(ViewEvent::getUrl(['event' => $draft->uuid], panel: 'student'))->assertNotFound();

        actingAs($world->teacher['a']);
        get(ViewEvent::getUrl(['event' => $draft->uuid], panel: 'teacher'))->assertOk()->assertSee(__('events.view.draft_banner'));
    });

    it('shows the next registered or organised events on the dashboard widget', function (): void {
        $world = $this->world;
        eventsSignIn('student', $world->shared['a']);

        expect(UpcomingEvents::canView())->toBeTrue();
        Livewire::test(UpcomingEvents::class)->assertSee($world->event['a']->title);

        eventsSignIn('student', $world->alone['a']);
        Livewire::test(UpcomingEvents::class)->assertSee(__('events.widget.empty'));

        eventsSignIn('admin', $world->admin['a']);
        expect(UpcomingEvents::canView())->toBeFalse();
    });
});

describe('check-in', function (): void {
    it('redirects a scanned ticket to the check-in page of the organiser panel', function (): void {
        $world = $this->world;
        $code = $world->registration['a']->ticket_code;

        actingAs($world->teacher['a']);
        get(route('events.check-in', $code))
            ->assertRedirect(EventCheckIn::getUrl(['event' => $world->event['a']->uuid, 'code' => $code], panel: 'teacher'));

        actingAs($world->admin['a']);
        get(route('events.check-in', $code))
            ->assertRedirect(EventCheckIn::getUrl(['event' => $world->event['a']->uuid, 'code' => $code], panel: 'admin'));

        foreach ([$world->shared['a'], $world->openTeacher['a'], $world->admin['b'], $world->teacher['b']] as $user) {
            actingAs($user);
            get(route('events.check-in', $code))->assertNotFound();
        }

        actingAs($world->teacher['a']);
        get(route('events.check-in', str_repeat('x', 32)))->assertNotFound();
    });

    it('checks in a typed or prefilled code, refuses twice and undoes', function (): void {
        $world = $this->world;
        $registration = $world->registration['a'];
        eventsSignIn('teacher', $world->teacher['a']);

        $page = Livewire::withQueryParams(['code' => $registration->ticket_code])
            ->test(EventCheckIn::class, ['event' => $world->event['a']])
            ->assertSet('code', $registration->ticket_code)
            ->call('checkIn')
            ->assertSet('resultTone', 'success')
            ->assertSet('code', '')
            ->set('code', $registration->ticket_code)
            ->call('checkIn')
            ->assertSet('resultTone', 'danger');

        expect($registration->fresh()->checked_in_by)->toBe($world->teacher['a']->id);

        $page->call('undoCheckIn', $registration->uuid)->assertSet('resultTone', 'success');

        expect($registration->fresh()->checked_in_at)->toBeNull();

        actingAs($world->openTeacher['a']);
        get(EventCheckIn::getUrl(['event' => $world->event['a']->uuid], panel: 'teacher'))->assertNotFound();
    });

    it('renders the ticket QR code as an inline SVG of the check-in URL', function (): void {
        $svg = app(EventTicketQr::class)->svg($this->world->registration['a']);

        expect($svg)->toStartWith('<svg')
            ->and(app(EventTicketQr::class)->url($this->world->registration['a']))->toBe(route('events.check-in', $this->world->registration['a']->ticket_code));
    });
});

describe('attendance export', function (): void {
    it('streams a UTF-8 CSV with a byte order mark to the organiser', function (): void {
        $world = $this->world;
        $world->registration['a']->update(['checked_in_at' => now()]);
        actingAs($world->teacher['a']);

        $response = get(route('events.attendance', $world->event['a']->uuid))->assertOk();
        $csv = $response->streamedContent();
        $lines = preg_split('/\r?\n/', trim($csv));

        expect($csv)->toStartWith("\xEF\xBB\xBF")
            ->and(str_getcsv(substr($lines[0], 3)))->toBe([
                __('events.export.columns.name'),
                __('events.export.columns.email'),
                __('events.export.columns.status'),
                __('events.export.columns.registered_at'),
                __('events.export.columns.checked_in_at'),
            ])
            ->and($lines)->toHaveCount(2)
            ->and($lines[1])->toContain($world->shared['a']->email);
    });

    it('refuses other members and other institutions', function (): void {
        $world = $this->world;

        actingAs($world->shared['a']);
        get(route('events.attendance', $world->event['a']->uuid))->assertForbidden();

        actingAs($world->admin['b']);
        get(route('events.attendance', $world->event['a']->uuid))->assertNotFound();

        actingAs($world->admin['a']);
        get(route('events.attendance', $world->event['a']->uuid))->assertOk();
    });
});

describe('event resource', function (): void {
    it('lists only the teacher own events and the institution events for administrators', function (): void {
        $world = $this->world;
        $other = CurrentInstitution::instance()->runUnrestricted(fn (): Event => Event::factory()->organisedBy($world->openTeacher['a'])->create());

        eventsSignIn('teacher', $world->teacher['a']);
        Livewire::test(ListEvents::class)
            ->assertCanSeeTableRecords([$world->event['a']])
            ->assertCanNotSeeTableRecords([$other, $world->event['b']]);

        eventsSignIn('admin', $world->admin['a']);
        Livewire::test(ListEvents::class)
            ->assertCanSeeTableRecords([$world->event['a'], $other])
            ->assertCanNotSeeTableRecords([$world->event['b']]);

        actingAs($world->shared['a']);
        get('/teacher/manage/events')->assertRedirect();
    });

    it('creates, publishes and cancels an event as a teacher', function (): void {
        $world = $this->world;
        eventsSignIn('teacher', $world->openTeacher['a']);

        Livewire::test(CreateEvent::class)
            ->fillForm([
                'title' => 'أمسية التطوع',
                'type' => 'workshop',
                'format' => 'online',
                'online_url' => 'https://meet.example.org/asr',
                'starts_at' => now()->addDays(3)->setTime(18, 0)->toDateTimeString(),
                'ends_at' => now()->addDays(3)->setTime(20, 0)->toDateTimeString(),
                'capacity' => 2,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $event = Event::query()->where('title', 'أمسية التطوع')->firstOrFail();

        expect($event->organizer_id)->toBe($world->openTeacher['a']->id)
            ->and($event->status)->toBe(EventStatus::Draft);

        Livewire::test(EditEvent::class, ['record' => $event->uuid])
            ->callAction('publish')
            ->assertNotified(__('events.toasts.published'));

        expect($event->fresh()->status)->toBe(EventStatus::Published);

        Livewire::test(EditEvent::class, ['record' => $event->uuid])
            ->callAction(TestAction::make('cancelEvent'))
            ->assertNotified(__('events.toasts.cancelled'));

        expect($event->fresh()->status)->toBe(EventStatus::Cancelled);
    });

    it('validates the schedule in the form', function (): void {
        eventsSignIn('teacher', $this->world->openTeacher['a']);

        Livewire::test(CreateEvent::class)
            ->fillForm([
                'title' => 'فعالية',
                'type' => 'workshop',
                'format' => 'on_site',
                'location' => '',
                'starts_at' => now()->addDays(3)->toDateTimeString(),
                'ends_at' => now()->addDays(2)->toDateTimeString(),
            ])
            ->call('create')
            ->assertHasFormErrors(['ends_at', 'location']);
    });

    it('checks in, undoes and removes from the registrations relation manager', function (): void {
        $world = $this->world;
        $registration = $world->registration['a'];
        $waiting = EventRegistration::factory()->waitlisted()->create(['event_id' => $world->event['a']->id, 'user_id' => $world->alone['a']->id]);
        $world->event['a']->update(['capacity' => 1]);
        eventsSignIn('teacher', $world->teacher['a']);

        $manager = Livewire::test(RegistrationsRelationManager::class, ['ownerRecord' => $world->event['a'], 'pageClass' => EditEvent::class])
            ->assertCanSeeTableRecords([$registration, $waiting])
            ->callAction(TestAction::make('checkIn')->table($registration))
            ->assertNotified(__('events.toasts.checked_in'));

        expect($registration->fresh()->isCheckedIn())->toBeTrue();

        $manager->callAction(TestAction::make('undoCheckIn')->table($registration))
            ->callAction(TestAction::make('remove')->table($registration))
            ->assertNotified(__('events.toasts.registration_removed'));

        expect($registration->fresh()->status)->toBe(RegistrationStatus::Cancelled)
            ->and($waiting->fresh()->status)->toBe(RegistrationStatus::Registered);
    });
});

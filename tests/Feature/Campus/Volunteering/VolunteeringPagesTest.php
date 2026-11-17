<?php

use App\Enums\CalendarEntryKind;
use App\Enums\EventStatus;
use App\Enums\HoursStatus;
use App\Enums\RegistrationStatus;
use App\Enums\VolunteerStatus;
use App\Filament\Shared\Pages\Calendar\Calendar;
use App\Filament\Shared\Pages\Volunteering\ViewInitiative;
use App\Filament\Shared\Pages\Volunteering\Volunteering;
use App\Filament\Shared\Widgets\VolunteerHoursStat;
use App\Models\Initiative;
use App\Models\InitiativeSession;
use App\Models\InitiativeVolunteer;
use App\Models\User;
use App\Models\VolunteerHour;
use App\Settings\FeatureSettings;
use App\Support\Calendar\CalendarEntry;
use App\Support\Calendar\CalendarFeed;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Member pages (Phases 5-6 contract §8.1): Volunteering (tabs, totals), ViewInitiative (sign up, withdraw, log and
 * delete hours, isolation), the VolunteerHoursStat widget, CalendarFeed and the Calendar page.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
});

function volunteeringPageSignIn(string $panel, User $user): void
{
    actingAs($user);
    Filament::setCurrentPanel($panel);
}

function volunteeringApprovedHour(CampusWorld $world, string $hours): VolunteerHour
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): VolunteerHour => VolunteerHour::factory()->approved()->create([
        'initiative_id' => $world->initiative['a']->id,
        'user_id' => $world->shared['a']->id,
        'hours' => $hours,
    ]));
}

describe('volunteering page', function (): void {
    it('lists open initiatives, the member\'s initiatives and hours with the totals', function (): void {
        $world = $this->world;
        $draft = Initiative::factory()->supervisedBy($world->teacher['a'])->create(['title' => 'مسودة لا تظهر']);
        CurrentInstitution::instance()->runUnrestricted(fn () => $world->initiative['b']->update(['title' => 'مبادرة المؤسسة الأخرى']));
        volunteeringApprovedHour($world, '2.50');
        volunteeringPageSignIn('student', $world->shared['a']);

        Livewire::test(Volunteering::class)
            ->assertSee($world->initiative['a']->title)
            ->assertDontSee($draft->title)
            ->assertDontSee($world->initiative['b']->title)
            ->assertSee(__('volunteering.card.joined'))
            ->assertSee(__('volunteering.stats.hours_value', ['hours' => '2.5']))
            ->set('tab', 'hours')
            ->assertSee(__('volunteering.hours.line', ['hours' => '2.5', 'date' => now()->isoFormat('LL')]))
            ->set('tab', 'nonsense')
            ->assertSet('tab', 'open');

        volunteeringPageSignIn('student', $world->alone['a']);
        Livewire::test(Volunteering::class, ['tab' => 'mine'])
            ->assertSee(__('volunteering.empty_mine.heading'));
    });

    it('is closed when the module is off', function (): void {
        $settings = app(FeatureSettings::class);
        $settings->initiatives = false;
        $settings->save();

        actingAs($this->world->shared['a']);
        get(Volunteering::getUrl(panel: 'student'))->assertForbidden();
    });
});

describe('initiative page', function (): void {
    it('lets a participant sign up, log hours, delete pending ones and withdraw', function (): void {
        $world = $this->world;
        $initiative = $world->initiative['a'];
        volunteeringPageSignIn('student', $world->alone['a']);

        Livewire::test(ViewInitiative::class, ['initiative' => $initiative])
            ->assertActionVisible('signUp')
            ->assertActionHidden('logHours')
            ->assertActionHidden('withdraw')
            ->callAction('signUp')
            ->assertNotified(__('volunteering.toasts.signed_up'))
            ->assertActionVisible('logHours')
            ->callAction('logHours', data: ['worked_on' => now()->toDateString(), 'hours' => 13, 'description' => 'عمل'])
            ->assertHasActionErrors(['hours']);

        $page = Livewire::test(ViewInitiative::class, ['initiative' => $initiative])
            ->callAction('logHours', data: ['worked_on' => now()->toDateString(), 'hours' => 2, 'description' => 'جمع النفايات قرب الساقية.'])
            ->assertHasNoActionErrors()
            ->assertNotified(__('volunteering.toasts.hours_logged'));

        $hour = VolunteerHour::query()->where('user_id', $world->alone['a']->id)->sole();
        expect($hour->status)->toBe(HoursStatus::Pending);

        $page->assertSee('جمع النفايات قرب الساقية.')
            ->callAction('deleteHour', arguments: ['hour' => $hour->uuid])
            ->assertNotified(__('volunteering.toasts.hour_deleted'))
            ->callAction('withdraw')
            ->assertNotified(__('volunteering.toasts.withdrew'));

        expect(VolunteerHour::query()->find($hour->id))->toBeNull()
            ->and(InitiativeVolunteer::query()->where('user_id', $world->alone['a']->id)->sole()->status)->toBe(VolunteerStatus::Withdrawn);
    });

    it('never deletes someone else\'s or reviewed hours', function (): void {
        $world = $this->world;
        $reviewed = volunteeringApprovedHour($world, '1.00');
        $others = CurrentInstitution::instance()->runUnrestricted(fn (): VolunteerHour => VolunteerHour::factory()->create([
            'initiative_id' => $world->initiative['a']->id,
            'user_id' => $world->alone['a']->id,
        ]));
        volunteeringPageSignIn('student', $world->shared['a']);

        Livewire::test(ViewInitiative::class, ['initiative' => $world->initiative['a']])
            ->callAction('deleteHour', arguments: ['hour' => $reviewed->uuid])
            ->assertNotNotified(__('volunteering.toasts.hour_deleted'))
            ->callAction('deleteHour', arguments: ['hour' => $others->uuid])
            ->assertNotNotified(__('volunteering.toasts.hour_deleted'));

        expect(VolunteerHour::query()->find($reviewed->id))->not->toBeNull()
            ->and(VolunteerHour::query()->find($others->id))->not->toBeNull();
    });

    it('answers 404 for initiatives of another institution and drafts', function (): void {
        $world = $this->world;
        $draft = Initiative::factory()->supervisedBy($world->teacher['a'])->create();
        actingAs($world->shared['a']);

        get(ViewInitiative::getUrl(['initiative' => $world->initiative['b']->uuid], panel: 'student'))->assertNotFound();
        get(ViewInitiative::getUrl(['initiative' => $draft->uuid], panel: 'student'))->assertNotFound();
        get(ViewInitiative::getUrl(['initiative' => $world->initiative['a']->uuid], panel: 'student'))
            ->assertOk()
            ->assertSee($world->initiative['a']->title);
    });

    it('shows the supervisor the way to manage, not to sign up', function (): void {
        $world = $this->world;
        volunteeringPageSignIn('teacher', $world->openTeacher['a']);

        Livewire::test(ViewInitiative::class, ['initiative' => $world->initiative['a']])
            ->assertActionHidden('signUp')
            ->assertActionVisible('manage');
    });
});

describe('dashboard widget', function (): void {
    it('shows the approved and pending totals to participants only', function (): void {
        $world = $this->world;
        volunteeringApprovedHour($world, '3.00');
        volunteeringPageSignIn('student', $world->shared['a']);

        expect(VolunteerHoursStat::canView())->toBeTrue();
        Livewire::test(VolunteerHoursStat::class)
            ->assertSee(__('volunteering.stats.approved'))
            ->assertSee('3');

        volunteeringPageSignIn('admin', $world->admin['a']);
        expect(VolunteerHoursStat::canView())->toBeFalse();
    });
});

describe('calendar', function (): void {
    it('collects organised and registered events and volunteering sessions in the range', function (): void {
        $world = $this->world;
        $feed = app(CalendarFeed::class);
        $from = CarbonImmutable::now()->startOfMonth()->subMonth();
        $to = CarbonImmutable::now()->addMonths(2);
        $session = InitiativeSession::factory()->create([
            'initiative_id' => $world->initiative['a']->id,
            'title' => 'حصة الغرس',
            'starts_at' => now()->addDay()->setTime(9, 0),
            'ends_at' => now()->addDay()->setTime(12, 0),
        ]);
        InitiativeSession::factory()->create([
            'initiative_id' => $world->initiative['a']->id,
            'starts_at' => now()->addYear(),
            'ends_at' => now()->addYear()->addHour(),
        ]);

        $kinds = fn (User $user): array => $feed->entriesFor($user, $from, $to)
            ->map(fn (CalendarEntry $entry): string => $entry->kind->value)
            ->sort()->values()->all();

        actingAs($world->shared['a']);
        expect($kinds($world->shared['a']))->toBe([CalendarEntryKind::InitiativeSession->value, CalendarEntryKind::RegisteredEvent->value]);

        actingAs($world->teacher['a']);
        expect($kinds($world->teacher['a']))->toBe([CalendarEntryKind::OrganisedEvent->value]);

        actingAs($world->openTeacher['a']);
        $entries = $feed->entriesFor($world->openTeacher['a'], $from, $to);
        expect($entries)->toHaveCount(1)
            ->and($entries->first()->title)->toContain('حصة الغرس')
            ->and($entries->first()->url)->toContain('/teacher/volunteering/'.$world->initiative['a']->uuid);

        actingAs($world->alone['a']);
        expect($feed->entriesFor($world->alone['a'], $from, $to))->toBeEmpty();
        expect($session->exists)->toBeTrue();
    });

    it('leaves out cancelled events, cancelled registrations and other ranges', function (): void {
        $world = $this->world;
        $feed = app(CalendarFeed::class);
        $from = CarbonImmutable::now()->startOfMonth()->subMonth();
        $to = CarbonImmutable::now()->addMonths(2);

        $world->registration['a']->update(['status' => RegistrationStatus::Cancelled]);
        expect($feed->entriesFor($world->shared['a'], $from, $to)->pluck('kind')->all())->not->toContain(CalendarEntryKind::RegisteredEvent);

        $world->event['a']->update(['status' => EventStatus::Cancelled]);
        expect($feed->entriesFor($world->teacher['a'], $from, $to))->toBeEmpty();

        $world->event['a']->update(['status' => EventStatus::Published]);
        $far = CarbonImmutable::now()->addYears(3);
        expect($feed->entriesFor($world->teacher['a'], $far, $far->addMonth()))->toBeEmpty();
    });

    it('renders the month grid, navigates months and switches to the list', function (): void {
        $world = $this->world;
        $event = $world->event['a'];
        $month = CarbonImmutable::parse($event->starts_at)->format('Y-m');
        volunteeringPageSignIn('teacher', $world->teacher['a']);

        $page = Livewire::test(Calendar::class, ['month' => $month])
            ->assertSee($event->title)
            ->assertSee(__('calendar.next'));

        $page->call('nextMonth')
            ->assertSet('month', CarbonImmutable::createFromFormat('!Y-m', $month)->addMonth()->format('Y-m'))
            ->call('previousMonth')
            ->assertSet('month', $month)
            ->set('display', 'list')
            ->assertSee($event->title)
            ->set('display', 'grid')
            ->assertSet('display', 'month')
            ->set('month', '2020-13')
            ->assertSet('month', now()->format('Y-m'));
    });

    it('starts the week on Saturday in Arabic and Monday in French', function (): void {
        volunteeringPageSignIn('student', $this->world->shared['a']);
        $page = new Calendar;
        $page->month = '2026-11';

        app()->setLocale('ar');
        expect($page->weeks()[0][0]['date']->dayOfWeek)->toBe(CarbonImmutable::SATURDAY)
            ->and(collect($page->weeks())->every(fn (array $week): bool => count($week) === 7))->toBeTrue();

        app()->setLocale('fr');
        expect($page->weeks()[0][0]['date']->dayOfWeek)->toBe(CarbonImmutable::MONDAY);
    });

    it('opens in the admin panel for administrators and not for partners', function (): void {
        actingAs($this->world->admin['a']);
        get(Calendar::getUrl(panel: 'admin'))->assertOk();

        actingAs($this->world->partner);
        expect(get(Calendar::getUrl(panel: 'admin'))->status())->toBeIn([302, 403]);
    });
});

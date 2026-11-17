<?php

use App\Filament\Admin\Pages\Settings\ManageMessagingSettings;
use App\Filament\Shared\Pages\Announcements\Announcements;
use App\Filament\Shared\Pages\Calendar\Calendar;
use App\Filament\Shared\Pages\Events\EventCheckIn;
use App\Filament\Shared\Pages\Events\Events;
use App\Filament\Shared\Pages\Events\ViewEvent;
use App\Filament\Shared\Pages\Messaging\Messages;
use App\Filament\Shared\Pages\Notifications\NotificationCenter;
use App\Filament\Shared\Pages\Notifications\NotificationSettings;
use App\Filament\Shared\Pages\Volunteering\ViewInitiative;
use App\Filament\Shared\Pages\Volunteering\Volunteering;
use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Filament\Shared\Resources\Events\EventResource;
use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Settings\FeatureSettings;
use Tests\Feature\Campus\Support\CampusWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * The campus pages (Phases 5-6 contract §8.1) and the shared resources (§8.2): URLs, panels, roles, module flags and
 * institution isolation.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
});

function turnCampusFeatureOff(string $feature): void
{
    $settings = app(FeatureSettings::class);
    $settings->{$feature} = false;
    $settings->save();
}

it('uses the contract URLs and route names', function (): void {
    expect(Messages::getUrl(panel: 'student'))->toEndWith('/student/messages')
        ->and(NotificationCenter::getUrl(panel: 'partner'))->toEndWith('/partner/notifications')
        ->and(NotificationSettings::getUrl(panel: 'admin'))->toEndWith('/admin/notifications/settings')
        ->and(Announcements::getUrl(panel: 'teacher'))->toEndWith('/teacher/announcements')
        ->and(Events::getUrl(panel: 'student'))->toEndWith('/student/events')
        ->and(ViewEvent::getUrl(['event' => 'x'], panel: 'admin'))->toEndWith('/admin/events/x')
        ->and(EventCheckIn::getUrl(['event' => 'x'], panel: 'teacher'))->toEndWith('/teacher/events/x/check-in')
        ->and(Volunteering::getUrl(panel: 'student'))->toEndWith('/student/volunteering')
        ->and(ViewInitiative::getUrl(['initiative' => 'y'], panel: 'teacher'))->toEndWith('/teacher/volunteering/y')
        ->and(Calendar::getUrl(panel: 'admin'))->toEndWith('/admin/calendar')
        ->and(route('filament.student.pages.messages'))->toEndWith('/student/messages')
        ->and(route('filament.teacher.pages.events.view', ['event' => 'x']))->toEndWith('/teacher/events/x')
        ->and(route('filament.admin.pages.events.check-in', ['event' => 'x']))->toEndWith('/admin/events/x/check-in')
        ->and(route('filament.student.pages.volunteering.view', ['initiative' => 'y']))->toEndWith('/student/volunteering/y')
        ->and(route('filament.partner.pages.notifications.settings'))->toEndWith('/partner/notifications/settings')
        ->and(route('events.index'))->toEndWith('/events')
        ->and(route('events.check-in', str_repeat('a', 32)))->toEndWith('/events/check-in/'.str_repeat('a', 32));
});

it('serves the member pages to students and teachers', function (): void {
    $world = $this->world;

    actingAs($world->shared['a']);
    foreach ([Messages::class, NotificationCenter::class, NotificationSettings::class, Announcements::class, Events::class, Volunteering::class, Calendar::class] as $page) {
        get($page::getUrl(panel: 'student'))->assertOk();
    }
    get(ViewEvent::getUrl(['event' => $world->event['a']->uuid], panel: 'student'))->assertOk()->assertSee($world->event['a']->title);
    get(ViewInitiative::getUrl(['initiative' => $world->initiative['a']->uuid], panel: 'student'))->assertOk();

    actingAs($world->teacher['a']);
    foreach ([Messages::class, Announcements::class, Events::class, Volunteering::class, Calendar::class] as $page) {
        get($page::getUrl(panel: 'teacher'))->assertOk();
    }
    get(EventCheckIn::getUrl(['event' => $world->event['a']->uuid], panel: 'teacher'))->assertOk();
});

it('serves the admin pages and the shared resources to administrators', function (): void {
    $world = $this->world;

    actingAs($world->admin['a']);
    get(Messages::getUrl(panel: 'admin'))->assertOk();
    get(Calendar::getUrl(panel: 'admin'))->assertOk();
    get(ViewEvent::getUrl(['event' => $world->event['a']->uuid], panel: 'admin'))->assertOk();
    get(EventCheckIn::getUrl(['event' => $world->event['a']->uuid], panel: 'admin'))->assertOk();
    get(AnnouncementResource::getUrl(panel: 'admin'))->assertOk();
    get(EventResource::getUrl(panel: 'admin'))->assertOk();
    get(InitiativeResource::getUrl(panel: 'admin'))->assertOk();
    get(ManageMessagingSettings::getUrl(panel: 'admin'))->assertForbidden();

    actingAs($world->national);
    get(ManageMessagingSettings::getUrl(panel: 'admin'))->assertOk();

    actingAs($world->teacher['a']);
    get(EventResource::getUrl(panel: 'teacher'))->assertOk();
    get(InitiativeResource::getUrl(panel: 'teacher'))->assertOk();
    get(AnnouncementResource::getUrl(panel: 'teacher'))->assertOk();

    actingAs($world->alone['a']);
    get('/student/manage/events')->assertNotFound();
});

it('refuses the pages of the wrong panel or role', function (): void {
    $world = $this->world;

    actingAs($world->admin['a']);
    get(Announcements::getUrl(panel: 'admin'))->assertForbidden();
    get(Events::getUrl(panel: 'admin'))->assertForbidden();
    get(Volunteering::getUrl(panel: 'admin'))->assertForbidden();

    actingAs($world->partner);
    get(Messages::getUrl(panel: 'partner'))->assertForbidden();
    get(Calendar::getUrl(panel: 'partner'))->assertForbidden();
    get(Events::getUrl(panel: 'partner'))->assertForbidden();

    actingAs($world->alone['a']);
    get(EventCheckIn::getUrl(['event' => $world->event['a']->uuid], panel: 'student'))->assertForbidden();
    get(EventCheckIn::getUrl(['event' => $world->event['a']->uuid], panel: 'teacher'))->assertRedirect();
});

it('refuses the pages when their module is off', function (): void {
    $world = $this->world;

    foreach (['messaging', 'announcements', 'events', 'initiatives'] as $feature) {
        turnCampusFeatureOff($feature);
    }

    actingAs($world->shared['a']);
    foreach ([Messages::class, Announcements::class, Events::class, Volunteering::class, Calendar::class] as $page) {
        get($page::getUrl(panel: 'student'))->assertForbidden();
    }
    get(ViewEvent::getUrl(['event' => $world->event['a']->uuid], panel: 'student'))->assertForbidden();
    get(NotificationCenter::getUrl(panel: 'student'))->assertOk();
});

it('answers 404 for records of another institution or that the member cannot see', function (): void {
    $world = $this->world;

    actingAs($world->shared['a']);
    get(ViewEvent::getUrl(['event' => $world->event['b']->uuid], panel: 'student'))->assertNotFound();
    get(ViewInitiative::getUrl(['initiative' => $world->initiative['b']->uuid], panel: 'student'))->assertNotFound();
    get(ViewEvent::getUrl(['event' => 'not-a-uuid'], panel: 'student'))->assertNotFound();

    actingAs($world->openTeacher['a']);
    get(EventCheckIn::getUrl(['event' => $world->event['a']->uuid], panel: 'teacher'))->assertNotFound();

    actingAs($world->admin['a']);
    get(EventCheckIn::getUrl(['event' => $world->event['b']->uuid], panel: 'admin'))->assertNotFound();
});

it('answers 404 for unknown private campus files', function (): void {
    actingAs($this->world->teacher['a']);

    get(route('messaging.files.show', '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'))->assertNotFound();
    get(route('announcements.files.show', '9b1deb4d-3b7d-4bad-9bdd-2b0d7b3dcb6d'))->assertNotFound();
});

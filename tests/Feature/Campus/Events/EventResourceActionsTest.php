<?php

use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Filament\Shared\Resources\Events\EventResource;
use App\Filament\Shared\Resources\Events\Pages\EditEvent;
use App\Filament\Shared\Resources\Events\Pages\ListEvents;
use App\Models\EventRegistration;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * EventResource's edit form and destructive actions (Phases 5-6 contract §8.2): saving through EventService (a larger
 * capacity promotes the waiting list, a cancelled event is read-only), deleting from the edit page or the list, and
 * restoring or permanently deleting a deleted event (EventPolicy: administrators with the Restore/ForceDelete
 * permissions only).
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
});

it('saves the edit form and promotes the waiting list when the capacity grows', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $event->update(['capacity' => 1]);
    $waiting = EventRegistration::factory()->waitlisted()->create(['event_id' => $event->id, 'user_id' => $world->alone['a']->id]);

    $this->actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    Livewire::test(EditEvent::class, ['record' => $event->uuid])
        ->fillForm(['title' => 'ملتقى العمل التطوعي', 'capacity' => 2])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($event->refresh())
        ->title->toBe('ملتقى العمل التطوعي')
        ->capacity->toBe(2)
        ->and($waiting->refresh()->status)->toBe(RegistrationStatus::Registered);
});

it('lets the organiser save their own event from the teacher panel', function (): void {
    $world = $this->world;
    $event = $world->event['a'];

    $this->actingAs($world->teacher['a']);
    Filament::setCurrentPanel('teacher');

    Livewire::test(EditEvent::class, ['record' => $event->uuid])
        ->fillForm(['location' => 'قاعة المحاضرات الكبرى'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($event->refresh()->location)->toBe('قاعة المحاضرات الكبرى');
});

it('keeps a cancelled event read-only', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $event->forceFill(['status' => EventStatus::Cancelled])->save();
    $title = $event->title;

    $this->actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    Livewire::test(EditEvent::class, ['record' => $event->uuid])
        ->fillForm(['title' => 'عنوان لا يحفظ'])
        ->call('save')
        ->assertHasFormErrors(['title']);

    expect($event->refresh()->title)->toBe($title);
});

it('deletes an event from its edit page', function (): void {
    $world = $this->world;
    $event = $world->event['a'];

    $this->actingAs($world->teacher['a']);
    Filament::setCurrentPanel('teacher');

    Livewire::test(EditEvent::class, ['record' => $event->uuid])
        ->assertActionHidden(RestoreAction::class)
        ->assertActionHidden(ForceDeleteAction::class)
        ->callAction(DeleteAction::class)
        ->assertRedirect(EventResource::getUrl('index', panel: 'teacher'));

    $this->assertSoftDeleted($event);
});

it('does not offer another teacher the deletion of an event they do not organise', function (): void {
    $world = $this->world;

    $this->actingAs($world->openTeacher['a']);
    Filament::setCurrentPanel('teacher');

    $this->get(EventResource::getUrl('edit', ['record' => $world->event['a']->uuid], panel: 'teacher'))->assertNotFound();

    $this->assertNotSoftDeleted($world->event['a']);
});

it('deletes, restores and permanently deletes an event from the list as an administrator', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $registration = $world->registration['a'];

    $this->actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    Livewire::test(ListEvents::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($event));

    $this->assertSoftDeleted($event);

    Livewire::test(ListEvents::class)
        ->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$event])
        ->assertActionHidden(TestAction::make(DeleteAction::class)->table($event))
        ->callAction(TestAction::make(RestoreAction::class)->table($event));

    $this->assertNotSoftDeleted($event);

    $event->delete();

    Livewire::test(ListEvents::class)
        ->filterTable('trashed', false)
        ->callAction(TestAction::make(ForceDeleteAction::class)->table($event));

    $this->assertModelMissing($event);
    $this->assertModelMissing($registration);
});

it('never lets the organising teacher restore or permanently delete their deleted event', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $event->delete();

    $this->actingAs($world->teacher['a']);
    Filament::setCurrentPanel('teacher');

    Livewire::test(ListEvents::class)
        ->filterTable('trashed', false)
        ->assertCanSeeTableRecords([$event])
        ->assertActionHidden(TestAction::make(RestoreAction::class)->table($event))
        ->assertActionHidden(TestAction::make(ForceDeleteAction::class)->table($event));

    $this->assertSoftDeleted($event);
});

it('restores and permanently deletes a deleted event from its edit page', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $event->delete();

    $this->actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    // EditEvent lists RestoreAction and ForceDeleteAction, which only show on a deleted event: the page must open it.
    $this->get(EventResource::getUrl('edit', ['record' => $event->uuid], panel: 'admin'))->assertOk();

    Livewire::test(EditEvent::class, ['record' => $event->uuid])
        ->assertActionHidden(DeleteAction::class)
        ->callAction(RestoreAction::class);

    $this->assertNotSoftDeleted($event);

    $event->delete();

    Livewire::test(EditEvent::class, ['record' => $event->uuid])
        ->callAction(ForceDeleteAction::class);

    $this->assertModelMissing($event);
});

it('still hides the deleted events of other organizers from a teacher', function (): void {
    $world = $this->world;
    $event = $world->event['a'];
    $event->delete();

    $outsider = createUser(Role::Teacher);
    $this->actingAs($outsider);
    Filament::setCurrentPanel('teacher');

    $this->get(EventResource::getUrl('edit', ['record' => $event->uuid], panel: 'teacher'))->assertNotFound();
});

<?php

use App\Filament\Shared\Resources\Initiatives\InitiativeResource;
use App\Filament\Shared\Resources\Initiatives\Pages\EditInitiative;
use App\Models\InitiativeVolunteer;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * The delete action of EditInitiative (Phases 5-6 contract §8.2), written through InitiativeService: the supervising
 * teacher and the institution administrator soft delete an initiative (its volunteers are kept for the record);
 * nobody else reaches it.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = CampusWorld::create();
});

it('lets the supervising teacher delete their initiative from its edit page', function (): void {
    $world = $this->world;
    $initiative = $world->initiative['a'];

    $this->actingAs($world->openTeacher['a']);
    Filament::setCurrentPanel('teacher');

    Livewire::test(EditInitiative::class, ['record' => $initiative->getRouteKey()])
        ->assertActionVisible(DeleteAction::class)
        ->callAction(DeleteAction::class)
        ->assertRedirect(InitiativeResource::getUrl('index', panel: 'teacher'));

    $this->assertSoftDeleted($initiative);

    expect(InitiativeVolunteer::query()->where('initiative_id', $initiative->id)->where('user_id', $world->shared['a']->id)->exists())->toBeTrue();
});

it('lets the institution administrator delete an initiative from its edit page', function (): void {
    $world = $this->world;
    $initiative = $world->initiative['a'];

    $this->actingAs($world->admin['a']);
    Filament::setCurrentPanel('admin');

    Livewire::test(EditInitiative::class, ['record' => $initiative->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertRedirect(InitiativeResource::getUrl('index', panel: 'admin'));

    $this->assertSoftDeleted($initiative);
});

it('keeps the initiatives of other teachers and other institutions out of reach', function (): void {
    $world = $this->world;

    $this->actingAs($world->teacher['a']);
    $this->get(InitiativeResource::getUrl('edit', ['record' => $world->initiative['a']->getRouteKey()], panel: 'teacher'))->assertNotFound();

    $this->actingAs($world->admin['b']);
    $this->get(InitiativeResource::getUrl('edit', ['record' => $world->initiative['a']->getRouteKey()], panel: 'admin'))->assertNotFound();

    $this->assertNotSoftDeleted($world->initiative['a']);
});

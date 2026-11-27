<?php

use App\Enums\ProjectStatus;
use App\Filament\Admin\Resources\Projects\Pages\ViewProject;
use App\Filament\Admin\Resources\Projects\ProjectResource;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Notifications\Projects\ProjectStatusChanged;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\RestoreAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * The committee actions of the admin ProjectResource view page not covered elsewhere (Phase 7 contract §8.2): reject
 * (note and a submitted review required), start an accepted project, delete and restore. Each goes through
 * ProjectWorkflow / ProjectService, which authorise again and notify the team.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();
    $this->actingAs($this->world->admin['a']);
    Filament::setCurrentPanel('admin');
});

it('rejects a reviewed project with a note and tells the team', function (): void {
    $world = $this->world;
    $project = $world->underReview['a'];
    $world->review['a']->delete();
    ProjectReview::factory()->submitted()->create([
        'project_id' => $project->id,
        'reviewer_id' => $world->reviewer['a']->id,
        'assigned_by' => $world->admin['a']->id,
    ]);

    Livewire::test(ViewProject::class, ['record' => $project->uuid])
        ->assertActionVisible('reject')
        ->callAction('reject', data: ['note' => 'المشروع خارج نطاق برنامج المسؤولية الاجتماعية.'])
        ->assertHasNoActionErrors()
        ->assertNotified(__('projects.toasts.decided'));

    expect($project->refresh())
        ->status->toBe(ProjectStatus::Rejected)
        ->decision_note->toBe('المشروع خارج نطاق برنامج المسؤولية الاجتماعية.')
        ->decided_by->toBe($world->admin['a']->id)
        ->decided_at->not->toBeNull();

    Notification::assertSentTo($world->lead['a'], ProjectStatusChanged::class);
});

it('requires a note to reject a project', function (): void {
    $project = $this->world->underReview['a'];

    Livewire::test(ViewProject::class, ['record' => $project->uuid])
        ->callAction('reject', data: ['note' => ''])
        ->assertHasActionErrors(['note' => 'required']);

    expect($project->refresh()->status)->toBe(ProjectStatus::UnderReview);
    Notification::assertNothingSentTo($this->world->lead['a']);
});

it('refuses to reject a project that has no submitted review', function (): void {
    $project = $this->world->underReview['a'];

    Livewire::test(ViewProject::class, ['record' => $project->uuid])
        ->callAction('reject', data: ['note' => 'لا توجد مراجعة بعد.'])
        ->assertNotified(__('projects.errors.review_required'));

    expect($project->refresh())
        ->status->toBe(ProjectStatus::UnderReview)
        ->decided_at->toBeNull();
});

it('starts an accepted project', function (): void {
    $world = $this->world;
    $project = CurrentInstitution::instance()->runUnrestricted(
        fn (): Project => Project::factory()->withTeam($world->lead['a'], [$world->member['a']])->accepted()->create(),
    );

    Livewire::test(ViewProject::class, ['record' => $world->underReview['a']->uuid])
        ->assertActionHidden('start');

    Livewire::test(ViewProject::class, ['record' => $project->uuid])
        ->assertActionVisible('start')
        ->assertActionHidden('reject')
        ->callAction('start')
        ->assertNotified(__('projects.toasts.started'))
        ->assertActionHidden('start')
        ->assertActionVisible('complete');

    expect($project->refresh()->status)->toBe(ProjectStatus::InProgress);

    Notification::assertSentTo([$world->lead['a'], $world->member['a']], ProjectStatusChanged::class);
});

it('deletes a project and restores it from its view page', function (): void {
    $project = $this->world->draft['a'];

    Livewire::test(ViewProject::class, ['record' => $project->uuid])
        ->assertActionHidden(RestoreAction::class)
        ->callAction('delete')
        ->assertNotified(__('projects.toasts.deleted'))
        ->assertRedirect(ProjectResource::getUrl('index'));

    $this->assertSoftDeleted($project);

    Livewire::test(ViewProject::class, ['record' => $project->uuid])
        ->assertActionHidden('delete')
        ->assertActionVisible(RestoreAction::class)
        ->callAction(RestoreAction::class);

    $this->assertNotSoftDeleted($project);
});

it('does not offer the committee actions to an administrator of another institution', function (): void {
    $this->actingAs($this->world->admin['b']);

    $this->get(ViewProject::getUrl(['record' => $this->world->underReview['a']->uuid], panel: 'admin'))->assertNotFound();

    expect($this->world->underReview['a']->refresh()->status)->toBe(ProjectStatus::UnderReview);
    $this->assertNotSoftDeleted($this->world->underReview['a']);
});

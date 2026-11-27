<?php

use App\Enums\ProjectStatus;
use App\Filament\Shared\Pages\Projects\MyProjects;
use App\Filament\Shared\Pages\Projects\ProjectWorkspace;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Notifications\Projects\ProjectStatusChanged;
use App\Support\Institutions\CurrentInstitution;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * The team's header actions on ProjectWorkspace (Phase 7 contract §8.1) not covered elsewhere: the lead withdraws a
 * submitted project, starts an accepted one and deletes a draft; a member leaves the team. Each action is shown per
 * ProjectPolicy and goes through ProjectService / ProjectWorkflow.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();
    Filament::setCurrentPanel('student');
});

function workspaceProject(Closure $state): Project
{
    return CurrentInstitution::instance()->runUnrestricted($state);
}

it('lets the lead withdraw a submitted project back to draft', function (): void {
    $world = $this->world;
    $project = workspaceProject(fn (): Project => Project::factory()->withTeam($world->lead['a'], [$world->member['a']])->submitted()->create());

    $this->actingAs($world->member['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])->assertActionHidden('withdraw');

    $this->actingAs($world->lead['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])
        ->assertActionVisible('withdraw')
        ->callAction('withdraw')
        ->assertNotified(__('projects.toasts.withdrawn'))
        ->assertActionHidden('withdraw')
        ->assertActionVisible('submit');

    expect($project->refresh()->status)->toBe(ProjectStatus::Draft);

    Notification::assertSentTo($world->member['a'], ProjectStatusChanged::class);
});

it('lets the lead start an accepted project', function (): void {
    $world = $this->world;
    $project = workspaceProject(fn (): Project => Project::factory()->withTeam($world->lead['a'], [$world->member['a']])->accepted()->create());

    $this->actingAs($world->member['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])->assertActionHidden('start');

    $this->actingAs($world->lead['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])
        ->assertActionVisible('start')
        ->callAction('start')
        ->assertNotified(__('projects.toasts.started'))
        ->assertActionHidden('start');

    expect($project->refresh()->status)->toBe(ProjectStatus::InProgress);

    Notification::assertSentTo($world->member['a'], ProjectStatusChanged::class);
    Notification::assertNotSentTo($world->lead['a'], ProjectStatusChanged::class);
});

it('lets a member leave the team but not the lead', function (): void {
    $world = $this->world;
    $project = $world->draft['a'];

    $this->actingAs($world->lead['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])->assertActionHidden('leave');

    $this->actingAs($world->member['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])
        ->assertActionVisible('leave')
        ->callAction('leave')
        ->assertNotified(__('projects.toasts.left'))
        ->assertRedirect(MyProjects::getUrl());

    expect(ProjectMember::query()->where('project_id', $project->id)->where('user_id', $world->member['a']->id)->exists())->toBeFalse()
        ->and(ProjectMember::query()->where('project_id', $project->id)->where('user_id', $world->lead['a']->id)->exists())->toBeTrue();
});

it('lets the lead delete a draft', function (): void {
    $world = $this->world;
    $project = $world->draft['a'];

    $this->actingAs($world->member['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])->assertActionHidden('delete');

    $this->actingAs($world->lead['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])
        ->assertActionVisible('delete')
        ->callAction('delete')
        ->assertNotified(__('projects.toasts.deleted'))
        ->assertRedirect(MyProjects::getUrl());

    $this->assertSoftDeleted($project);
});

it('does not let the lead delete a project once it is under review', function (): void {
    $world = $this->world;
    $project = $world->underReview['a'];

    $this->actingAs($world->lead['a']);
    Livewire::test(ProjectWorkspace::class, ['project' => $project])
        ->assertActionHidden('delete')
        ->assertActionHidden('withdraw')
        ->assertActionHidden('start');

    $this->assertNotSoftDeleted($project);
    expect($project->refresh()->status)->toBe(ProjectStatus::UnderReview);
});

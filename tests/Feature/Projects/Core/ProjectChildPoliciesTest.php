<?php

use App\Enums\PitchDayStatus;
use App\Models\PitchEntry;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * Child policies of the projects module (Phase 7 contract §5.2): team rows and pitch entries are read like their
 * parent and never written through a policy (ProjectService / PitchDayService only).
 */

beforeEach(function (): void {
    $this->world = ProjectWorld::create();
});

/**
 * @param  list<string>  $expected  labels of ProjectWorld::everyone() allowed
 */
function expectProjectChildAllowedExactly(ProjectWorld $world, string $ability, mixed $arguments, array $expected): void
{
    $allowed = [];

    foreach ($world->everyone() as $label => $user) {
        if (Gate::forUser($user)->allows($ability, $arguments)) {
            $allowed[] = $label;
        }
    }

    expect($allowed)->toEqualCanonicalizing($expected, "Ability [{$ability}]");
}

function projectTeamRow(Project $project, int $userId): ProjectMember
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): ProjectMember => ProjectMember::query()
        ->with('project')
        ->where('project_id', $project->id)
        ->where('user_id', $userId)
        ->firstOrFail());
}

function reloadedPitchEntry(PitchEntry $entry): PitchEntry
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): PitchEntry => PitchEntry::query()
        ->with(['pitchDay', 'journey'])
        ->findOrFail($entry->id));
}

it('lets those who may read the project read its team rows, within their institution', function (): void {
    $world = $this->world;

    expectProjectChildAllowedExactly($world, 'view', projectTeamRow($world->draft['a'], $world->member['a']->id), ['national', 'admin.a', 'lead.a', 'member.a']);
    expectProjectChildAllowedExactly($world, 'view', projectTeamRow($world->draft['b'], $world->lead['b']->id), ['national', 'admin.b', 'lead.b', 'member.b']);
    expectProjectChildAllowedExactly($world, 'view', projectTeamRow($world->showcased['a'], $world->member['a']->id), ['national', 'admin.a', 'reviewer.a', 'mentor.a', 'lead.a', 'member.a', 'outsider.a']);
    expectProjectChildAllowedExactly($world, 'viewAny', ProjectMember::class, ['national', 'admin.a', 'admin.b']);
});

it('never writes team rows through the policy', function (): void {
    $world = $this->world;
    $row = projectTeamRow($world->draft['a'], $world->lead['a']->id);

    expectProjectChildAllowedExactly($world, 'create', ProjectMember::class, []);
    expectProjectChildAllowedExactly($world, 'deleteAny', ProjectMember::class, []);
    expectProjectChildAllowedExactly($world, 'update', $row, []);
    expectProjectChildAllowedExactly($world, 'delete', $row, []);
});

it('lets those who may read the pitch day read its entries, and the journey owner once the day is closed', function (): void {
    $world = $this->world;

    expectProjectChildAllowedExactly($world, 'view', reloadedPitchEntry($world->entry['b']), ['reviewer.b', 'admin.b', 'national']);
    expectProjectChildAllowedExactly($world, 'viewAny', PitchEntry::class, ['national', 'admin.a', 'admin.b']);

    CurrentInstitution::instance()->runUnrestricted(fn () => $world->pitchDay['b']->forceFill(['status' => PitchDayStatus::Closed, 'closed_at' => now()])->save());

    expectProjectChildAllowedExactly($world, 'view', reloadedPitchEntry($world->entry['b']), ['reviewer.b', 'admin.b', 'national', 'lead.b']);
    expectProjectChildAllowedExactly($world, 'view', reloadedPitchEntry($world->entry['a']), ['reviewer.a', 'admin.a', 'national']);
});

it('never writes pitch entries through the policy', function (): void {
    $world = $this->world;
    $entry = reloadedPitchEntry($world->entry['a']);

    expectProjectChildAllowedExactly($world, 'create', PitchEntry::class, []);
    expectProjectChildAllowedExactly($world, 'deleteAny', PitchEntry::class, []);
    expectProjectChildAllowedExactly($world, 'update', $entry, []);
    expectProjectChildAllowedExactly($world, 'delete', $entry, []);
});

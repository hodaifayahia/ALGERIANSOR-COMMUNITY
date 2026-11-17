<?php

use App\Enums\MfiStage;
use App\Enums\PitchDayStatus;
use App\Enums\ProjectStatus;
use App\Models\LeanCanvas;
use App\Models\MfiFeedback;
use App\Models\MfiJourney;
use App\Models\MfiStageSubmission;
use App\Models\PitchDay;
use App\Models\PitchScore;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\ProjectVote;
use App\Models\User;
use App\Settings\FeatureSettings;
use App\Settings\ProjectSettings;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\Gate;
use Tests\Feature\Projects\Support\ProjectWorld;

/*
 * Phase 7 policies (contract §5.2): ability × role × ownership/assignment × institution × module flag.
 */

beforeEach(function (): void {
    $this->world = ProjectWorld::create();
});

/**
 * @param  list<string>  $expected  labels of ProjectWorld::everyone() allowed
 */
function expectAllowedExactly(ProjectWorld $world, string $ability, mixed $arguments, array $expected): void
{
    $allowed = [];

    foreach ($world->everyone() as $label => $user) {
        if (Gate::forUser($user)->allows($ability, $arguments)) {
            $allowed[] = $label;
        }
    }

    expect($allowed)->toEqualCanonicalizing($expected, "Ability [{$ability}]");
}

function projectFeatureOff(string $feature): void
{
    $settings = app(FeatureSettings::class);
    $settings->{$feature} = false;
    $settings->save();
}

function updateProject(Project $project, array $attributes): Project
{
    return CurrentInstitution::instance()->runUnrestricted(function () use ($project, $attributes): Project {
        $project->forceFill($attributes)->save();

        return $project->refresh();
    });
}

it('lets the committee, the team, reviewers and voters view a project', function (): void {
    $world = $this->world;

    expectAllowedExactly($world, 'view', $world->draft['a'], ['national', 'admin.a', 'lead.a', 'member.a']);
    expectAllowedExactly($world, 'view', $world->underReview['a'], ['national', 'admin.a', 'lead.a', 'reviewer.a']);
    expectAllowedExactly($world, 'view', $world->showcased['a'], ['national', 'admin.a', 'reviewer.a', 'mentor.a', 'lead.a', 'member.a', 'outsider.a']);
    expectAllowedExactly($world, 'viewAny', Project::class, ['national', 'admin.a', 'admin.b', 'reviewer.a', 'reviewer.b', 'mentor.a', 'mentor.b', 'lead.a', 'lead.b', 'member.a', 'member.b', 'outsider.a', 'outsider.b']);
    expectAllowedExactly($world, 'create', Project::class, ['lead.a', 'lead.b', 'member.a', 'member.b', 'outsider.a', 'outsider.b']);
});

it('lets the team edit drafts and the lead manage, submit, withdraw and delete', function (): void {
    $world = $this->world;
    $draft = $world->draft['a'];

    expectAllowedExactly($world, 'update', $draft, ['lead.a', 'member.a']);
    expectAllowedExactly($world, 'manageTeam', $draft, ['lead.a']);
    expectAllowedExactly($world, 'leave', $draft, ['member.a']);
    expectAllowedExactly($world, 'submit', $draft, ['lead.a']);
    expectAllowedExactly($world, 'withdraw', $draft, []);
    expectAllowedExactly($world, 'delete', $draft, ['lead.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'restore', $draft, ['admin.a', 'national']);
    expectAllowedExactly($world, 'forceDelete', $draft, ['admin.a', 'national']);

    $submitted = updateProject($draft, ['status' => ProjectStatus::Submitted]);
    expectAllowedExactly($world, 'update', $submitted, []);
    expectAllowedExactly($world, 'withdraw', $submitted, ['lead.a']);
    expectAllowedExactly($world, 'delete', $submitted, ['admin.a', 'national']);
    expectAllowedExactly($world, 'assignReviewers', $submitted, ['admin.a', 'national']);

    $needsChanges = updateProject($draft, ['status' => ProjectStatus::NeedsChanges]);
    expectAllowedExactly($world, 'update', $needsChanges, ['lead.a', 'member.a']);
    expectAllowedExactly($world, 'submit', $needsChanges, ['lead.a']);
});

it('gives the committee the workflow abilities in the right states only', function (): void {
    $world = $this->world;
    $project = $world->underReview['a'];

    expectAllowedExactly($world, 'assignReviewers', $project, ['admin.a', 'national']);
    expectAllowedExactly($world, 'decide', $project, ['admin.a', 'national']);
    expectAllowedExactly($world, 'start', $project, []);
    expectAllowedExactly($world, 'manageVoting', $project, []);

    $accepted = updateProject($project, ['status' => ProjectStatus::Accepted]);
    expectAllowedExactly($world, 'decide', $accepted, []);
    expectAllowedExactly($world, 'start', $accepted, ['lead.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'manageVoting', $accepted, ['admin.a', 'national']);

    $inProgress = updateProject($project, ['status' => ProjectStatus::InProgress]);
    expectAllowedExactly($world, 'complete', $inProgress, ['admin.a', 'national']);
});

it('lets participants of the institution outside the team vote while the window is open', function (): void {
    $world = $this->world;
    $project = $world->showcased['a'];

    expectAllowedExactly($world, 'vote', $project, ['reviewer.a', 'mentor.a', 'lead.a', 'outsider.a']);
    expectAllowedExactly($world, 'viewVoteCount', $project, ['admin.a', 'national']);
    expectAllowedExactly($world, 'downloadAttachments', $project, ['admin.a', 'national', 'member.a']);

    $closed = updateProject($project, ['voting_starts_at' => now()->subDays(5), 'voting_ends_at' => now()->subMinute()]);
    expectAllowedExactly($world, 'vote', $closed, []);
    expect(Gate::forUser($world->outsider['a'])->allows('viewVoteCount', $closed))->toBeTrue();

    $settings = app(ProjectSettings::class);
    $settings->voting_enabled = false;
    $settings->save();

    $reopened = updateProject($project, ['voting_starts_at' => now()->subDay(), 'voting_ends_at' => now()->addDay()]);
    expectAllowedExactly($world, 'vote', $reopened, []);
    expectAllowedExactly($world, 'manageVoting', $reopened, []);
});

it('lets the reviewer score and the committee read and unassign reviews', function (): void {
    $world = $this->world;
    $review = $world->review['a'];

    expectAllowedExactly($world, 'view', $review, ['reviewer.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'update', $review, ['reviewer.a']);
    expectAllowedExactly($world, 'delete', $review, ['admin.a', 'national']);
    expectAllowedExactly($world, 'viewPrivateComment', $review, ['reviewer.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'downloadAttachments', $world->underReview['a'], ['reviewer.a', 'lead.a', 'admin.a', 'national']);

    $submitted = CurrentInstitution::instance()->runUnrestricted(function () use ($review): ProjectReview {
        $review->forceFill(['submitted_at' => now()])->save();

        return $review->refresh();
    });
    expectAllowedExactly($world, 'delete', $submitted, []);

    updateProject($world->underReview['a'], ['status' => ProjectStatus::Accepted]);
    expectAllowedExactly($world, 'update', $review->refresh(), []);

    $member = CurrentInstitution::instance()->runUnrestricted(fn () => $world->draft['a']->members()->first());
    $vote = CurrentInstitution::instance()->runUnrestricted(fn (): ProjectVote => ProjectVote::query()->create(['project_id' => $world->showcased['a']->id, 'user_id' => $world->outsider['a']->id]));
    expectAllowedExactly($world, 'view', $member, ['national', 'admin.a', 'lead.a', 'member.a']);
    expectAllowedExactly($world, 'update', $member, []);
    expectAllowedExactly($world, 'view', $vote, ['national', 'admin.a', 'reviewer.a', 'mentor.a', 'lead.a', 'member.a', 'outsider.a']);
    expectAllowedExactly($world, 'delete', $vote, []);
});

it('lets the owner, the mentor, the committee and jurors use a journey', function (): void {
    $world = $this->world;
    $journey = $world->journey['a'];

    expectAllowedExactly($world, 'view', $journey, ['lead.a', 'mentor.a', 'reviewer.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'update', $journey, ['lead.a']);
    expectAllowedExactly($world, 'submitStage', $journey, ['lead.a']);
    expectAllowedExactly($world, 'mentor', $journey, ['mentor.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'reviewStage', $journey, ['mentor.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'assignMentor', $journey, ['admin.a', 'national']);
    expectAllowedExactly($world, 'delete', $journey, ['admin.a', 'national']);
    expectAllowedExactly($world, 'create', MfiJourney::class, ['member.a', 'member.b', 'outsider.a', 'outsider.b']);

    $submission = CurrentInstitution::instance()->runUnrestricted(fn (): MfiStageSubmission => MfiStageSubmission::factory()->create(['mfi_journey_id' => $journey->id]));
    expectAllowedExactly($world, 'submitStage', $journey, []);
    expectAllowedExactly($world, 'review', $submission, ['mentor.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'view', $submission, ['lead.a', 'mentor.a', 'reviewer.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'update', $submission, []);

    $feedback = CurrentInstitution::instance()->runUnrestricted(fn (): MfiFeedback => MfiFeedback::factory()->create(['mfi_journey_id' => $journey->id, 'author_id' => $world->mentor['a']->id]));
    expectAllowedExactly($world, 'view', $feedback, ['lead.a', 'mentor.a', 'reviewer.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'view', $world->canvas['a'], ['lead.a', 'mentor.a', 'reviewer.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'update', $world->canvas['a'], []);

    $launched = CurrentInstitution::instance()->runUnrestricted(function () use ($journey): MfiJourney {
        $journey->forceFill(['stage' => MfiStage::Launch, 'launched_at' => now()])->save();

        return $journey->refresh();
    });
    expectAllowedExactly($world, 'update', $launched, []);

    // A deleted journey still counts: one journey per student.
    CurrentInstitution::instance()->runUnrestricted(fn () => $world->journey['b']->delete());
    expect(Gate::forUser($world->lead['b'])->allows('create', MfiJourney::class))->toBeFalse();
    expect(LeanCanvas::query()->count())->toBeGreaterThan(0);
});

it('lets administrators run pitch days and jurors score while scoring', function (): void {
    $world = $this->world;
    $day = $world->pitchDay['a'];

    expectAllowedExactly($world, 'view', $day, ['reviewer.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'update', $day, ['admin.a', 'national']);
    expectAllowedExactly($world, 'manageJury', $day, ['admin.a', 'national']);
    expectAllowedExactly($world, 'manageEntries', $day, ['admin.a', 'national']);
    expectAllowedExactly($world, 'openScoring', $day, []);
    expectAllowedExactly($world, 'close', $day, ['admin.a', 'national']);
    expectAllowedExactly($world, 'score', $day, ['reviewer.a']);
    expectAllowedExactly($world, 'create', PitchDay::class, ['admin.a', 'admin.b', 'national']);
    expectAllowedExactly($world, 'view', $world->entry['a'], ['reviewer.a', 'admin.a', 'national']);

    $score = CurrentInstitution::instance()->runUnrestricted(fn (): PitchScore => PitchScore::factory()->create(['pitch_entry_id' => $world->entry['a']->id, 'juror_id' => $world->reviewer['a']->id]));
    expectAllowedExactly($world, 'view', $score, ['reviewer.a', 'admin.a', 'national']);
    expectAllowedExactly($world, 'update', $score, []);

    $draft = CurrentInstitution::instance()->runUnrestricted(function () use ($day): PitchDay {
        $day->forceFill(['status' => PitchDayStatus::Draft])->save();

        return $day->refresh();
    });
    expectAllowedExactly($world, 'openScoring', $draft, ['admin.a', 'national']);
    expectAllowedExactly($world, 'score', $draft, []);

    $closed = CurrentInstitution::instance()->runUnrestricted(function () use ($day): PitchDay {
        $day->forceFill(['status' => PitchDayStatus::Closed, 'closed_at' => now()])->save();

        return $day->refresh();
    });
    expectAllowedExactly($world, 'manageJury', $closed, []);
    expectAllowedExactly($world, 'close', $closed, []);
    expectAllowedExactly($world, 'view', $world->entry['a']->refresh(), ['reviewer.a', 'admin.a', 'national', 'lead.a']);
});

it('turns the member abilities off with the module flags', function (): void {
    $world = $this->world;

    projectFeatureOff('projects');
    projectFeatureOff('incubator');

    expectAllowedExactly($world, 'create', Project::class, []);
    expectAllowedExactly($world, 'update', $world->draft['a'], []);
    expectAllowedExactly($world, 'vote', $world->showcased['a'], []);
    expectAllowedExactly($world, 'update', $world->review['a'], []);
    expectAllowedExactly($world, 'view', $world->draft['a'], ['national', 'admin.a', 'lead.a', 'member.a']);
    expectAllowedExactly($world, 'create', MfiJourney::class, []);
    expectAllowedExactly($world, 'update', $world->journey['a'], []);
    expectAllowedExactly($world, 'reviewStage', $world->journey['a'], ['admin.a', 'national']);
});

it('refuses inactive members', function (): void {
    $world = $this->world;
    $lead = $world->lead['a'];
    $lead->forceFill(['status' => 'suspended'])->save();

    expect(Gate::forUser($lead)->allows('update', $world->draft['a']))->toBeFalse()
        ->and(Gate::forUser($lead)->allows('create', Project::class))->toBeFalse()
        ->and(Gate::forUser($lead)->allows('update', $world->journey['a']))->toBeFalse()
        ->and(User::query()->whereKey($lead->id)->exists())->toBeTrue();
});

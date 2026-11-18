<?php

use App\Enums\ProjectCategory;
use App\Enums\ProjectMemberRole;
use App\Enums\ProjectStatus;
use App\Models\Cause;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\User;
use App\Notifications\Projects\ProjectMemberAdded;
use App\Notifications\Projects\ProjectStatusChanged;
use App\Notifications\Projects\ProjectSubmitted;
use App\Notifications\Projects\ReviewAssigned;
use App\Settings\ProjectSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Projects\ProjectService;
use App\Support\Projects\ProjectsException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Projects\Support\ProjectWorld;

use function Pest\Laravel\actingAs;

/*
 * ProjectService (Phase 7 contract §6, ADR P7-D): drafts, content and consent, team rules, submission and withdrawal.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();
    $this->service = app(ProjectService::class);
});

function srfpCause(): Cause
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): Cause => Cause::factory()->create());
}

function srfpComplete(Project $project): Project
{
    CurrentInstitution::instance()->runUnrestricted(function () use ($project): void {
        $project->causes()->sync([srfpCause()->id]);
    });

    return $project;
}

describe('drafts and content', function (): void {
    it('creates a draft with the lead as team lead and the chosen causes', function (): void {
        $lead = $this->world->outsider['a'];
        $cause = srfpCause();
        actingAs($lead);

        $project = $this->service->create($lead, [
            'title' => '  مكتبة متنقلة للأحياء  ',
            'summary' => 'كتب تجول بين الأحياء.',
            'category' => ProjectCategory::Education->value,
            'cause_ids' => [$cause->id],
            'status' => ProjectStatus::Accepted->value,
        ]);

        expect($project->status)->toBe(ProjectStatus::Draft)
            ->and($project->title)->toBe('مكتبة متنقلة للأحياء')
            ->and($project->institution_id)->toBe($this->world->a->id)
            ->and($project->lead_id)->toBe($lead->id)
            ->and($project->is_public)->toBeFalse()
            ->and($project->members()->sole()->role)->toBe(ProjectMemberRole::Lead)
            ->and($project->causes()->pluck('causes.id')->all())->toBe([$cause->id]);
    });

    it('refuses teachers, invalid content and causes of another institution', function (): void {
        $world = $this->world;

        expect(fn () => $this->service->create($world->reviewer['a'], ['title' => 'x', 'summary' => 'y', 'category' => 'health']))
            ->toThrow(AuthorizationException::class)
            ->and(fn () => $this->service->create($world->outsider['a'], ['title' => '', 'summary' => 'y', 'category' => 'nope']))
            ->toThrow(ValidationException::class);

        $foreign = CurrentInstitution::instance()->runUnrestricted(fn (): Cause => Cause::factory()->forInstitution($world->b)->create());

        expect(fn () => $this->service->create($world->outsider['a'], ['title' => 'x', 'summary' => 'y', 'category' => 'health', 'cause_ids' => [$foreign->id]]))
            ->toThrow(ValidationException::class);
    });

    it('lets the team edit drafts and projects needing changes only', function (): void {
        $world = $this->world;

        $this->service->update($world->member['a'], $world->draft['a'], ['title' => 'عنوان جديد', 'is_public' => true]);

        expect($world->draft['a']->fresh()->title)->toBe('عنوان جديد')
            ->and($world->draft['a']->fresh()->is_public)->toBeFalse()
            ->and(fn () => $this->service->update($world->lead['a'], $world->underReview['a'], ['title' => 'x']))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->service->update($world->outsider['a'], $world->draft['a'], ['title' => 'x']))->toThrow(AuthorizationException::class);

        $needsChanges = Project::factory()->withTeam($world->lead['a'])->needsChanges()->create();
        $this->service->update($world->lead['a'], $needsChanges, ['summary' => 'ملخص معدل']);

        expect($needsChanges->fresh()->summary)->toBe('ملخص معدل');
    });

    it('lets only the lead give or withdraw the public consent, at any status', function (): void {
        $world = $this->world;
        $project = $world->showcased['a'];

        $this->service->update($world->member['a'], $project, ['is_public' => false]);
        expect($project->fresh()->is_public)->toBeFalse();

        $this->service->update($world->member['a'], $project, ['is_public' => true]);
        expect($project->fresh()->is_public)->toBeTrue();

        $this->service->update($world->lead['a'], $world->draft['a'], ['is_public' => true]);
        expect($world->draft['a']->fresh()->is_public)->toBeTrue()
            ->and(fn () => $this->service->update($world->member['a'], $world->draft['a'], ['is_public' => false]))
            ->toThrow(HttpException::class);
    });
});

describe('team', function (): void {
    it('adds active students of the institution up to the cap and notifies them', function (): void {
        $world = $this->world;

        $this->service->addMember($world->lead['a'], $world->draft['a'], $world->outsider['a']);

        expect($world->draft['a']->isMember($world->outsider['a']))->toBeTrue();
        Notification::assertSentTo($world->outsider['a'], ProjectMemberAdded::class);

        $settings = app(ProjectSettings::class);
        $settings->max_team_size = 3;
        $settings->save();
        $extra = User::factory()->forInstitution($world->a)->student()->create();

        expect(fn () => $this->service->addMember($world->lead['a'], $world->draft['a'], $extra))
            ->toThrow(ProjectsException::class, __('projects.errors.team_full', ['max' => 3]))
            ->and(fn () => $this->service->addMember($world->lead['a'], $world->draft['a'], $world->outsider['a']))
            ->toThrow(ProjectsException::class);
    });

    it('refuses other institutions, non-students, inactive students and non-leads', function (): void {
        $world = $this->world;
        $suspended = User::factory()->forInstitution($world->a)->student()->suspended()->create();

        foreach ([$world->outsider['b'], $world->reviewer['a'], $suspended] as $candidate) {
            expect(fn () => $this->service->addMember($world->lead['a'], $world->draft['a'], $candidate))
                ->toThrow(ProjectsException::class, __('projects.errors.invalid_member'));
        }

        expect(fn () => $this->service->addMember($world->member['a'], $world->draft['a'], $world->outsider['a']))
            ->toThrow(AuthorizationException::class)
            ->and(fn () => $this->service->addMember($world->lead['a'], $world->underReview['a'], $world->outsider['a']))
            ->toThrow(AuthorizationException::class);
    });

    it('lets the lead remove a member, a member leave, and never removes the lead', function (): void {
        $world = $this->world;
        $draft = $world->draft['a'];

        expect(fn () => $this->service->removeMember($world->member['a'], $draft, $world->lead['a']))
            ->toThrow(ProjectsException::class, __('projects.errors.lead_stays'))
            ->and(fn () => $this->service->removeMember($world->lead['a'], $draft, $world->lead['a']))
            ->toThrow(ProjectsException::class);

        $this->service->removeMember($world->member['a'], $draft, $world->member['a']);
        expect($draft->isMember($world->member['a']))->toBeFalse();

        $this->service->addMember($world->lead['a'], $draft, $world->outsider['a']);
        $this->service->removeMember($world->lead['a'], $draft, $world->outsider['a']);
        expect($draft->fresh()->members()->count())->toBe(1);
    });
});

describe('submission', function (): void {
    it('requires the content fields and a cause before submitting', function (): void {
        $world = $this->world;
        $world->draft['a']->update(['problem' => null]);

        try {
            $this->service->submit($world->lead['a'], $world->draft['a']);
            $this->fail('Submission should be refused.');
        } catch (ValidationException $exception) {
            expect($exception->errors())->toHaveKeys(['problem', 'cause_ids']);
        }

        expect($world->draft['a']->fresh()->status)->toBe(ProjectStatus::Draft)
            ->and(fn () => $this->service->submit($world->member['a'], $world->draft['a']))->toThrow(AuthorizationException::class);
    });

    it('submits a draft, logs it, notifies the committee and the team, and lets the lead withdraw', function (): void {
        $world = $this->world;
        $project = srfpComplete($world->draft['a']);

        $this->service->submit($world->lead['a'], $project);

        expect($project->fresh()->status)->toBe(ProjectStatus::Submitted)
            ->and($project->fresh()->submitted_at)->not->toBeNull();
        Notification::assertSentTo($world->admin['a'], ProjectSubmitted::class);
        Notification::assertNotSentTo($world->admin['b'], ProjectSubmitted::class);
        Notification::assertSentTo($world->member['a'], ProjectStatusChanged::class, fn (ProjectStatusChanged $n): bool => $n->to === ProjectStatus::Submitted);
        Notification::assertNotSentTo($world->lead['a'], ProjectStatusChanged::class);

        $activity = $project->activitiesAsSubject()->where('event', 'status_changed')->sole();
        expect($activity->getProperty('from'))->toBe('draft')->and($activity->getProperty('to'))->toBe('submitted');

        expect(fn () => $this->service->withdraw($world->member['a'], $project->fresh()))->toThrow(AuthorizationException::class);
        $this->service->withdraw($world->lead['a'], $project->fresh());
        expect($project->fresh()->status)->toBe(ProjectStatus::Draft);
    });

    it('reopens the reviews on resubmission (P7-D) and notifies the reviewers again', function (): void {
        $world = $this->world;
        $project = srfpComplete(Project::factory()->withTeam($world->lead['a'])->needsChanges()->create());
        $review = ProjectReview::factory()->submitted()->create(['project_id' => $project->id, 'reviewer_id' => $world->reviewer['a']->id]);

        $this->service->submit($world->lead['a'], $project);

        $review->refresh();
        expect($project->fresh()->status)->toBe(ProjectStatus::UnderReview)
            ->and($review->submitted_at)->toBeNull()
            ->and($review->scores)->toEqual(['relevance' => 4, 'feasibility' => 4, 'impact' => 4, 'innovation' => 4, 'sustainability' => 4]);
        Notification::assertSentTo($world->reviewer['a'], ReviewAssigned::class);

        $fresh = srfpComplete(Project::factory()->withTeam($world->lead['a'])->needsChanges()->create());
        $this->service->submit($world->lead['a'], $fresh);
        expect($fresh->fresh()->status)->toBe(ProjectStatus::Submitted);
    });

    it('lets the lead delete a draft only', function (): void {
        $world = $this->world;

        expect(fn () => $this->service->delete($world->lead['a'], $world->underReview['a']))->toThrow(AuthorizationException::class);

        $this->service->delete($world->lead['a'], $world->draft['a']);
        expect($world->draft['a']->fresh()->trashed())->toBeTrue();
    });
});

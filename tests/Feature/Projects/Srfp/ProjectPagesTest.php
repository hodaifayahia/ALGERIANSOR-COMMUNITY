<?php

use App\Enums\NotificationCategory;
use App\Enums\ProjectStatus;
use App\Enums\ReviewRecommendation;
use App\Filament\Admin\Pages\Settings\ManageProjectSettings;
use App\Filament\Admin\Resources\Projects\Pages\ListProjects;
use App\Filament\Admin\Resources\Projects\Pages\ViewProject;
use App\Filament\Admin\Resources\Projects\RelationManagers\ReviewsRelationManager;
use App\Filament\Shared\Pages\Projects\MyProjects;
use App\Filament\Shared\Pages\Projects\ProjectReviews;
use App\Filament\Shared\Pages\Projects\ProjectVoting;
use App\Filament\Shared\Pages\Projects\ProjectWorkspace;
use App\Filament\Shared\Pages\Projects\ReviewProject;
use App\Models\Cause;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\User;
use App\Notifications\Projects\ProjectMemberAdded;
use App\Notifications\Projects\ProjectStatusChanged;
use App\Settings\ProjectSettings;
use App\Support\Institutions\CurrentInstitution;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Feature\Projects\Support\ProjectWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * SRFP pages (Phase 7 contract §8.1–8.2): MyProjects, ProjectWorkspace, ProjectVoting, ProjectReviews/ReviewProject,
 * the committee resource (table, view actions, Reviews relation manager), the settings page and the notifications.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();

    CurrentInstitution::instance()->runUnrestricted(function (): void {
        foreach (['draft', 'underReview', 'showcased'] as $kind) {
            foreach (['a', 'b'] as $key) {
                $this->world->{$kind}[$key]->update(['title' => "مشروع {$kind} {$key}"]);
            }
        }
    });
});

function srfpSignIn(string $panel, User $user): void
{
    actingAs($user);
    Filament::setCurrentPanel($panel);
}

describe('student pages', function (): void {
    it('lists the member\'s projects and creates a draft', function (): void {
        $world = $this->world;
        srfpSignIn('student', $world->lead['a']);

        Livewire::test(MyProjects::class)
            ->assertSee($world->draft['a']->title)
            ->assertSee($world->underReview['a']->title)
            ->assertDontSee($world->showcased['a']->title)
            ->callAction('create', data: ['title' => 'سوق تضامني للكتب', 'summary' => 'تبادل الكتب المستعملة بين الطلبة.', 'category' => 'solidarity'])
            ->assertHasNoActionErrors()
            ->assertRedirect(ProjectWorkspace::getUrl(['project' => Project::query()->where('title', 'سوق تضامني للكتب')->sole()->uuid]));
    });

    it('saves the content, manages the team and submits from the workspace', function (): void {
        $world = $this->world;
        $cause = CurrentInstitution::instance()->runUnrestricted(fn (): Cause => Cause::factory()->create());
        srfpSignIn('student', $world->lead['a']);

        Livewire::test(ProjectWorkspace::class, ['project' => $world->draft['a']])
            ->fillForm(['title' => 'عنوان محدّث', 'cause_ids' => [$cause->id]])
            ->call('save')
            ->assertNotified(__('projects.toasts.saved'))
            ->callAction('addMember', data: ['user' => $world->outsider['a']->uuid])
            ->assertNotified(__('projects.toasts.member_added'))
            ->callAction(TestAction::make('removeMember')->arguments(['member' => $world->member['a']->uuid]))
            ->assertNotified(__('projects.toasts.member_removed'))
            ->callAction('consent', data: ['consent' => true])
            ->assertNotified(__('projects.toasts.made_public'))
            ->callAction('submit')
            ->assertNotified(__('projects.toasts.submitted'))
            ->assertActionHidden('submit')
            ->assertActionVisible('withdraw');

        $project = $world->draft['a']->fresh();
        expect($project->title)->toBe('عنوان محدّث')
            ->and($project->status)->toBe(ProjectStatus::Submitted)
            ->and($project->is_public)->toBeTrue()
            ->and($project->isMember($world->outsider['a']))->toBeTrue()
            ->and($project->isMember($world->member['a']))->toBeFalse();
        Notification::assertSentTo($world->outsider['a'], ProjectMemberAdded::class);
    });

    it('refuses team management to members and students of other institutions in the picker', function (): void {
        $world = $this->world;
        srfpSignIn('student', $world->member['a']);

        Livewire::test(ProjectWorkspace::class, ['project' => $world->draft['a']])
            ->assertActionHidden('addMember')
            ->assertActionHidden('submit')
            ->assertActionVisible('leave');

        srfpSignIn('student', $world->lead['a']);
        Livewire::test(ProjectWorkspace::class, ['project' => $world->draft['a']])
            ->callAction('addMember', data: ['user' => $world->outsider['b']->uuid]);

        expect($world->draft['a']->isMember($world->outsider['b']))->toBeFalse();
    });

    it('shows the team the reviews without reviewer names or private comments', function (): void {
        $world = $this->world;
        $world->review['a']->update([
            'submitted_at' => now(),
            'recommendation' => ReviewRecommendation::Revise,
            'public_comment' => 'ملاحظة عامة للفريق',
            'private_comment' => 'ملاحظة سرية للجنة',
        ]);
        srfpSignIn('student', $world->lead['a']);

        get(ProjectWorkspace::getUrl(['project' => $world->underReview['a']->uuid], panel: 'student'))
            ->assertOk()
            ->assertSee('ملاحظة عامة للفريق')
            ->assertSee(ReviewRecommendation::Revise->getLabel())
            ->assertDontSee('ملاحظة سرية للجنة')
            ->assertDontSee($world->reviewer['a']->display_name);
    });

    it('votes and withdraws from the voting page, and shows closed counts', function (): void {
        $world = $this->world;
        srfpSignIn('student', $world->lead['a']);

        Livewire::test(ProjectVoting::class)
            ->assertSee($world->showcased['a']->title)
            ->assertDontSee($world->showcased['b']->title)
            ->call('toggleVote', $world->showcased['a']->uuid)
            ->assertNotified(__('projects.toasts.voted'))
            ->call('toggleVote', $world->showcased['a']->uuid)
            ->assertNotified(__('projects.toasts.vote_withdrawn'))
            ->call('toggleVote', $world->showcased['b']->uuid)
            ->assertNotified(__('projects.errors.voting_not_open'));

        srfpSignIn('student', $world->member['a']);
        Livewire::test(ProjectVoting::class)->assertSee(__('projects.voting.own_project'));

        $world->showcased['a']->votes()->forceCreate(['user_id' => $world->outsider['a']->id, 'created_at' => now()]);
        $world->showcased['a']->update(['voting_ends_at' => now()->subMinute()]);

        srfpSignIn('teacher', $world->reviewer['a']);
        Livewire::test(ProjectVoting::class, ['tab' => 'results'])
            ->assertSee($world->showcased['a']->title)
            ->assertSee(__('projects.voting.count', ['count' => 1]));
    });
});

describe('teacher review pages', function (): void {
    it('lists assignments with a badge and submits the rubric with the live total', function (): void {
        $world = $this->world;
        srfpSignIn('teacher', $world->reviewer['a']);

        expect(ProjectReviews::getNavigationBadge())->toBe('1');
        Livewire::test(ProjectReviews::class)->assertSee($world->underReview['a']->title);

        Livewire::test(ReviewProject::class, ['review' => $world->review['a']])
            ->fillForm([
                'scores' => ['relevance' => 5, 'feasibility' => 5, 'impact' => 5, 'innovation' => 5, 'sustainability' => 5],
                'recommendation' => ReviewRecommendation::Accept->value,
                'public_comment' => 'عمل متقن',
            ])
            ->assertSee(__('projects.review.total', ['total' => '100.00']))
            ->call('saveDraft')
            ->assertNotified(__('projects.toasts.review_saved'))
            ->callAction('submit')
            ->assertNotified(__('projects.toasts.review_submitted'));

        $review = $world->review['a']->fresh();
        expect($review->isSubmitted())->toBeTrue()->and((float) $review->total)->toBe(100.0)
            ->and(ProjectReviews::getNavigationBadge())->toBeNull();
    });

    it('does not open another teacher\'s review', function (): void {
        $world = $this->world;
        srfpSignIn('teacher', $world->mentor['a']);

        get(ReviewProject::getUrl(['review' => $world->review['a']->uuid], panel: 'teacher'))->assertNotFound();
    });
});

describe('committee resource', function (): void {
    it('lists the institution\'s projects with review and vote counts', function (): void {
        $world = $this->world;
        srfpSignIn('admin', $world->admin['a']);

        Livewire::test(ListProjects::class)
            ->assertCanSeeTableRecords([$world->draft['a'], $world->underReview['a'], $world->showcased['a']])
            ->assertCanNotSeeTableRecords([$world->draft['b']])
            ->filterTable('status', ProjectStatus::UnderReview->value)
            ->assertCanSeeTableRecords([$world->underReview['a']])
            ->assertCanNotSeeTableRecords([$world->draft['a']]);
    });

    it('decides from the view page and assigns reviewers from the relation manager', function (): void {
        $world = $this->world;
        $project = $world->underReview['a'];
        srfpSignIn('admin', $world->admin['a']);

        Livewire::test(ViewProject::class, ['record' => $project->uuid])
            ->assertActionVisible('accept')
            ->assertActionHidden('start')
            ->callAction('accept', data: ['note' => null])
            ->assertNotified(__('projects.errors.review_required'))
            ->callAction('requestChanges', data: ['note' => 'أضيفوا جدولًا زمنيًا.'])
            ->assertNotified(__('projects.toasts.decided'));

        expect($project->fresh()->status)->toBe(ProjectStatus::NeedsChanges);
        Notification::assertSentTo($world->lead['a'], ProjectStatusChanged::class);

        $submitted = Project::factory()->withTeam($world->lead['a'])->submitted()->create();

        Livewire::test(ReviewsRelationManager::class, ['ownerRecord' => $submitted, 'pageClass' => ViewProject::class])
            ->callAction(TestAction::make('assignReviewers')->table(), data: ['reviewers' => [$world->reviewer['a']->id, $world->mentor['a']->id]])
            ->assertNotified(__('projects.toasts.reviewers_assigned'));

        expect($submitted->fresh()->status)->toBe(ProjectStatus::UnderReview)
            ->and($submitted->reviews()->count())->toBe(2);

        $pending = $submitted->reviews()->where('reviewer_id', $world->mentor['a']->id)->sole();

        Livewire::test(ReviewsRelationManager::class, ['ownerRecord' => $submitted->fresh(), 'pageClass' => ViewProject::class])
            ->callAction(TestAction::make('unassign')->table($pending))
            ->assertNotified(__('projects.toasts.reviewer_unassigned'));

        expect(ProjectReview::query()->find($pending->id))->toBeNull();
    });

    it('opens and closes voting and completes from the view page', function (): void {
        $world = $this->world;
        $project = Project::factory()->withTeam($world->lead['a'])->inProgress()->create();
        srfpSignIn('admin', $world->admin['a']);

        Livewire::test(ViewProject::class, ['record' => $project->uuid])
            ->callAction('openVoting', data: ['ends_at' => now()->addDays(5)->toDateTimeString()])
            ->assertNotified(__('projects.toasts.voting_opened'))
            ->callAction('closeVoting')
            ->assertNotified(__('projects.toasts.voting_closed'))
            ->callAction('complete', data: ['note' => 'أُنجز'])
            ->assertNotified(__('projects.toasts.completed'));

        expect($project->fresh()->status)->toBe(ProjectStatus::Completed)
            ->and($project->fresh()->votingHasClosed())->toBeTrue();
    });

    it('does not open projects of another institution', function (): void {
        $world = $this->world;
        srfpSignIn('admin', $world->admin['a']);

        get(ViewProject::getUrl(['record' => $world->draft['b']->uuid], panel: 'admin'))->assertNotFound();
    });
});

describe('settings', function (): void {
    it('is for national administrators only and saves the weights', function (): void {
        $world = $this->world;
        srfpSignIn('admin', $world->admin['a']);
        get(ManageProjectSettings::getUrl(panel: 'admin'))->assertForbidden();

        srfpSignIn('admin', $world->national);
        Livewire::test(ManageProjectSettings::class)
            ->fillForm([
                'max_team_size' => 4,
                'rubric_weights' => ['relevance' => 40, 'feasibility' => 30, 'impact' => 30, 'innovation' => 0, 'sustainability' => 0],
                'voting_enabled' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        expect(ProjectSettings::maxTeamSize())->toBe(4)
            ->and(ProjectSettings::votingEnabled())->toBeFalse()
            ->and(ProjectSettings::rubricWeights()['innovation'])->toBe(0);
    });
});

it('sends the notifications in the projects category with a link the recipient can open', function (): void {
    $world = $this->world;
    $notification = new ProjectStatusChanged($world->draft['a'], ProjectStatus::Draft, ProjectStatus::Submitted, null, $world->lead['a']);

    expect($notification->shouldSend($world->member['a'], 'database'))->toBeTrue()
        ->and($notification->shouldSend($world->lead['a'], 'database'))->toBeFalse()
        ->and($notification->shouldSend($world->outsider['a'], 'database'))->toBeFalse()
        ->and($notification->toDatabase($world->member['a'])['viewData']['category'])->toBe(NotificationCategory::Projects->value)
        ->and($notification->toDatabase($world->member['a'])['actions'][0]['url'])->toEndWith('/student/projects/'.$world->draft['a']->uuid);
});

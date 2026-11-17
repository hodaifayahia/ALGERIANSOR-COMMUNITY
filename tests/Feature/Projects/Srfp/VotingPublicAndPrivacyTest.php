<?php

use App\Actions\Account\ExportPersonalData;
use App\Enums\ProjectMemberRole;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectReview;
use App\Models\ProjectVote;
use App\Settings\FeatureSettings;
use App\Settings\ProjectSettings;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Projects\ProjectEraser;
use App\Support\Projects\ProjectsException;
use App\Support\Projects\ProjectVoting;
use App\Support\PublicSite\Modules;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Feature\Projects\Support\ProjectWorld;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

/*
 * Support voting (ADR P7-F), the public `/projects` showcase and module nav (P7-G), the private attachment route,
 * the eraser (P7-H) and the demo seeder.
 */

beforeEach(function (): void {
    Notification::fake();
    $this->world = ProjectWorld::create();
    $this->voting = app(ProjectVoting::class);
});

describe('voting', function (): void {
    it('opens a window within the limits on showcased projects only', function (): void {
        $world = $this->world;
        $project = Project::factory()->withTeam($world->lead['a'])->accepted()->create();

        expect(fn () => $this->voting->open($world->admin['a'], $project, CarbonImmutable::now()->subHour()))
            ->toThrow(ProjectsException::class)
            ->and(fn () => $this->voting->open($world->admin['a'], $project, CarbonImmutable::now()->addDays(31)))
            ->toThrow(ProjectsException::class)
            ->and(fn () => $this->voting->open($world->admin['b'], $project, CarbonImmutable::now()->addDays(3)))
            ->toThrow(AuthorizationException::class)
            ->and(fn () => $this->voting->open($world->admin['a'], $world->underReview['a'], CarbonImmutable::now()->addDays(3)))
            ->toThrow(AuthorizationException::class);

        $this->voting->open($world->admin['a'], $project, CarbonImmutable::now()->addDays(3));

        expect($project->fresh()->votingIsOpen())->toBeTrue()
            ->and($project->activitiesAsSubject()->where('event', 'voting_opened')->exists())->toBeTrue();

        $this->voting->close($world->admin['a'], $project->fresh());

        expect($project->fresh()->votingHasClosed())->toBeTrue()
            ->and(fn () => $this->voting->close($world->admin['a'], $project->fresh()))->toThrow(ProjectsException::class);
    });

    it('takes one vote per participant, refuses the team and other institutions, and allows withdrawing', function (): void {
        $world = $this->world;
        $project = $world->showcased['a'];

        $this->voting->vote($world->lead['a'], $project);
        $this->voting->vote($world->lead['a'], $project);
        $this->voting->vote($world->reviewer['a'], $project);

        expect($project->votes()->count())->toBe(2)
            ->and($this->voting->hasVoted($world->lead['a'], $project))->toBeTrue()
            ->and(fn () => $this->voting->vote($world->member['a'], $project))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->voting->vote($world->lead['b'], $project))->toThrow(AuthorizationException::class)
            ->and(fn () => $this->voting->vote($world->admin['a'], $project))->toThrow(AuthorizationException::class);

        $this->voting->withdraw($world->lead['a'], $project);
        expect($this->voting->hasVoted($world->lead['a'], $project))->toBeFalse();

        $settings = app(ProjectSettings::class);
        $settings->voting_enabled = false;
        $settings->save();

        expect(fn () => $this->voting->vote($world->outsider['a'], $project))->toThrow(AuthorizationException::class);
    });

    it('hides the count from members until the window closes, but not from the committee', function (): void {
        $world = $this->world;
        $project = $world->showcased['a'];

        expect($world->lead['a']->can('viewVoteCount', $project))->toBeFalse()
            ->and($world->admin['a']->can('viewVoteCount', $project))->toBeTrue();

        $this->voting->vote($world->outsider['a'], $project);
        $this->voting->close($world->admin['a'], $project);

        expect($world->lead['a']->can('viewVoteCount', $project->fresh()))->toBeTrue()
            ->and($this->voting->closedFor($world->lead['a'])->pluck('votes_count', 'id')->all())->toBe([$project->id => 1])
            ->and($this->voting->openFor($world->lead['a'])->count())->toBe(0)
            ->and(fn () => $this->voting->vote($world->lead['a'], $project->fresh()))->toThrow(AuthorizationException::class);
    });

    it('rate limits votes', function (): void {
        config(['asr.projects.limits.votes_per_minute' => 2]);
        $world = $this->world;

        $this->voting->vote($world->lead['a'], $world->showcased['a']);
        $this->voting->withdraw($world->lead['a'], $world->showcased['a']);

        expect(fn () => $this->voting->vote($world->lead['a'], $world->showcased['a']))
            ->toThrow(ProjectsException::class, __('projects.errors.too_many_votes'));
    });
});

describe('public showcase', function (): void {
    it('lists the public showcased projects of the public institution without names, in every locale', function (): void {
        $world = $this->world;
        $closed = Project::factory()->withTeam($world->lead['a'])->completed()->public()->votingClosed()->create(['title' => 'مشروع منجز معروض']);
        ProjectVote::query()->forceCreate(['project_id' => $closed->id, 'user_id' => $world->outsider['a']->id, 'created_at' => now()]);
        $private = Project::factory()->withTeam($world->lead['a'])->accepted()->create(['title' => 'مشروع بلا موافقة']);
        CurrentInstitution::instance()->runUnrestricted(fn () => $world->showcased['b']->update(['title' => 'مشروع مؤسسة أخرى']));

        get(route('projects.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('projects/Index')
                ->has('projects', 2)
                ->where('projects.0.title', 'مشروع منجز معروض')
                ->where('projects.0.votes', 1)
                ->where('projects.0.team_size', 1)
                ->where('projects.1.votes', null)
                ->missing('projects.0.lead')
                ->has('categories'))
            ->assertDontSee($world->lead['a']->display_name)
            ->assertDontSee($private->title)
            ->assertDontSee('مشروع مؤسسة أخرى');

        get(route('fr.projects.index'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
            ->where('projects.0.category_label', trans('enums.project_category.'.$closed->category->value, [], 'fr')));
        get(route('en.projects.index'))->assertOk();
    });

    it('is a module of the public navigation while the flag is on', function (): void {
        expect(Modules::available('projects'))->toBeTrue();

        $settings = app(FeatureSettings::class);
        $settings->projects = false;
        $settings->save();

        expect(Modules::available('projects'))->toBeFalse();
        get(route('projects.index'))->assertNotFound();
    });
});

describe('attachments route', function (): void {
    it('serves attachments to the team, reviewers and committee only', function (): void {
        Storage::fake('local');
        $world = $this->world;
        $project = $world->underReview['a'];
        $media = $project->addMedia(UploadedFile::fake()->createWithContent('plan.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF"))->toMediaCollection(Project::ATTACHMENTS_COLLECTION);
        $url = route('projects.files.show', $media->uuid);

        foreach ([$world->lead['a'], $world->reviewer['a'], $world->admin['a']] as $allowed) {
            actingAs($allowed);
            get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        foreach ([$world->outsider['a'], $world->mentor['a'], $world->admin['b'], $world->lead['b']] as $denied) {
            actingAs($denied);
            get($url)->assertNotFound();
        }
    });
});

describe('erasure and export', function (): void {
    it('promotes the oldest member when the lead leaves and removes projects left empty', function (): void {
        $world = $this->world;
        $lead = $world->lead['a'];
        $draft = $world->draft['a'];
        $alone = $world->underReview['a'];
        ProjectVote::query()->forceCreate(['project_id' => $world->showcased['a']->id, 'user_id' => $lead->id, 'created_at' => now()]);

        expect(app(ProjectEraser::class)->exportMember($lead))->toMatchArray(['reviews_written' => 0, 'votes' => 1])
            ->and(app(ProjectEraser::class)->exportMember($lead)['projects'])->toHaveCount(2);

        CurrentInstitution::instance()->runUnrestricted(fn () => app(ProjectEraser::class)->eraseMember($lead));

        $draft = Project::withoutGlobalScopes()->find($draft->id);
        expect($draft->lead_id)->toBe($world->member['a']->id)
            ->and(ProjectMember::query()->where('project_id', $draft->id)->sole()->role)->toBe(ProjectMemberRole::Lead)
            ->and(Project::withoutGlobalScopes()->find($alone->id))->toBeNull()
            ->and(ProjectVote::query()->where('user_id', $lead->id)->exists())->toBeFalse();
    });

    it('keeps the reviews written by a purged reviewer and lists projects in the account export', function (): void {
        $world = $this->world;

        expect(app(ProjectEraser::class)->exportMember($world->reviewer['a'])['reviews_written'])->toBe(1);

        $data = app(ExportPersonalData::class)->handle($world->member['a']);
        expect($data['projects']['projects'] ?? [])->toHaveCount(2);

        CurrentInstitution::instance()->runUnrestricted(fn () => app(ProjectEraser::class)->eraseMember($world->reviewer['a']));
        expect(ProjectReview::query()->find($world->review['a']->id))->not->toBeNull();
    });
});

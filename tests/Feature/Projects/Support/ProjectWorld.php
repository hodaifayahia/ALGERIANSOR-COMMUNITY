<?php

namespace Tests\Feature\Projects\Support;

use App\Models\Institution;
use App\Models\LeanCanvas;
use App\Models\MfiJourney;
use App\Models\PitchDay;
use App\Models\PitchEntry;
use App\Models\Project;
use App\Models\ProjectReview;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;

/**
 * Projects fixture of the Phase 7 contract §13: institutions A (the primary one) and B, each with
 *
 * - members: an institution administrator, the teachers `reviewer` and `mentor`, the students `lead`, `member` and
 *   `outsider`;
 * - a draft project led by `lead` with `member`; an under-review project led by `lead` with a pending review for
 *   `reviewer`; an accepted public project led by `member` with an open voting window;
 * - a journey of `lead` mentored by `mentor` with one canvas;
 * - a scoring pitch day with `reviewer` as juror and the journey as entry;
 *
 * plus a national administrator and a partner. Built unrestricted, before anyone signs in.
 */
final class ProjectWorld
{
    public Institution $a;

    public Institution $b;

    /** @var array<string, User> */
    public array $admin = [];

    /** @var array<string, User> */
    public array $reviewer = [];

    /** @var array<string, User> */
    public array $mentor = [];

    /** @var array<string, User> */
    public array $lead = [];

    /** @var array<string, User> */
    public array $member = [];

    /** @var array<string, User> */
    public array $outsider = [];

    /** @var array<string, Project> */
    public array $draft = [];

    /** @var array<string, Project> */
    public array $underReview = [];

    /** @var array<string, ProjectReview> */
    public array $review = [];

    /** @var array<string, Project> */
    public array $showcased = [];

    /** @var array<string, MfiJourney> */
    public array $journey = [];

    /** @var array<string, LeanCanvas> */
    public array $canvas = [];

    /** @var array<string, PitchDay> */
    public array $pitchDay = [];

    /** @var array<string, PitchEntry> */
    public array $entry = [];

    public User $national;

    public User $partner;

    public static function create(): self
    {
        return CurrentInstitution::instance()->runUnrestricted(function (): self {
            $world = new self;
            $world->a = Institution::primary();
            $world->b = Institution::factory()->create();

            foreach (['a' => $world->a, 'b' => $world->b] as $key => $institution) {
                $world->build($key, $institution);
            }

            $world->national = User::factory()->admin()->withTwoFactor()->create();
            $world->partner = User::factory()->partner()->create();

            return $world;
        });
    }

    /**
     * Every member of the fixture (both institutions, the national administrator and the partner), keyed by a label.
     *
     * @return array<string, User>
     */
    public function everyone(): array
    {
        $users = ['national' => $this->national, 'partner' => $this->partner];

        foreach (['a', 'b'] as $key) {
            foreach (['admin', 'reviewer', 'mentor', 'lead', 'member', 'outsider'] as $role) {
                $users[$role.'.'.$key] = $this->{$role}[$key];
            }
        }

        return $users;
    }

    private function build(string $key, Institution $institution): void
    {
        $users = User::factory()->forInstitution($institution);

        $this->admin[$key] = $users->institutionAdmin()->withTwoFactor()->create();
        $this->reviewer[$key] = $users->teacher()->create();
        $this->mentor[$key] = $users->teacher()->create();
        $this->lead[$key] = $users->student()->create();
        $this->member[$key] = $users->student()->create();
        $this->outsider[$key] = $users->student()->create();

        $this->draft[$key] = Project::factory()->withTeam($this->lead[$key], [$this->member[$key]])->create();

        $this->underReview[$key] = Project::factory()->withTeam($this->lead[$key])->underReview()->create();
        $this->review[$key] = ProjectReview::factory()->create([
            'project_id' => $this->underReview[$key]->id,
            'reviewer_id' => $this->reviewer[$key]->id,
            'assigned_by' => $this->admin[$key]->id,
        ]);

        $this->showcased[$key] = Project::factory()->withTeam($this->member[$key])->accepted()->public()->votingOpen()->create();

        $this->journey[$key] = MfiJourney::factory()->forStudent($this->lead[$key])->withMentor($this->mentor[$key])->create();
        $this->canvas[$key] = LeanCanvas::factory()->forJourney($this->journey[$key])->create();

        $this->pitchDay[$key] = PitchDay::factory()->forInstitution($institution)->scoring()->create();
        $this->pitchDay[$key]->jurors()->attach($this->reviewer[$key]->id, ['created_at' => now()]);
        $this->entry[$key] = PitchEntry::factory()->create([
            'pitch_day_id' => $this->pitchDay[$key]->id,
            'mfi_journey_id' => $this->journey[$key]->id,
        ]);
    }
}

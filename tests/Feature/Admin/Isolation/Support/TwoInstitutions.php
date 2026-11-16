<?php

namespace Tests\Feature\Admin\Isolation\Support;

use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;

use function Pest\Laravel\actingAs;

/**
 * Isolation fixture of contract §9.3: institution A (the primary one) and institution B, each with a faculty, a
 * department, a local cause, members of every role (a second institution administrator included), a pending teacher,
 * a deleted student and the activity entries their creation wrote; plus a shared cause, a national administrator, a
 * partner and a platform-level activity entry (no institution).
 *
 * Built unrestricted, before anyone signs in (member-mode writes of another institution are refused).
 */
final class TwoInstitutions
{
    public Institution $a;

    public Institution $b;

    /** @var array<string, Faculty> */
    public array $faculty = [];

    /** @var array<string, Department> */
    public array $department = [];

    /** @var array<string, Cause> */
    public array $cause = [];

    /** @var array<string, User> */
    public array $admin = [];

    /** @var array<string, User> */
    public array $otherAdmin = [];

    /** @var array<string, User> */
    public array $student = [];

    /** @var array<string, User> */
    public array $teacher = [];

    /** @var array<string, User> */
    public array $pending = [];

    /** @var array<string, User> */
    public array $deleted = [];

    public Cause $sharedCause;

    public User $national;

    public User $partner;

    public static function create(): self
    {
        return CurrentInstitution::instance()->runUnrestricted(function (): self {
            $fixture = new self;
            $fixture->a = Institution::primary();
            $fixture->b = Institution::factory()->create();

            foreach (['a' => $fixture->a, 'b' => $fixture->b] as $key => $institution) {
                $fixture->faculty[$key] = Faculty::factory()->forInstitution($institution)->create(['code' => 'FST']);
                $fixture->department[$key] = Department::factory()->create(['faculty_id' => $fixture->faculty[$key]->id, 'code' => 'DMI']);
                $fixture->cause[$key] = Cause::factory()->forInstitution($institution)->create();

                $academic = ['faculty_id' => $fixture->faculty[$key]->id, 'department_id' => $fixture->department[$key]->id];

                $fixture->admin[$key] = User::factory()->forInstitution($institution)->institutionAdmin($academic)->withTwoFactor()->create();
                $fixture->otherAdmin[$key] = User::factory()->forInstitution($institution)->institutionAdmin($academic)->withTwoFactor()->create();
                $fixture->student[$key] = User::factory()->forInstitution($institution)->student([...$academic, 'student_id' => 'S-2026-001'])->create();
                $fixture->teacher[$key] = User::factory()->forInstitution($institution)->teacher($academic)->create();
                $fixture->pending[$key] = User::factory()->forInstitution($institution)->teacher($academic)->pending()->create();
                $fixture->deleted[$key] = User::factory()->forInstitution($institution)->student($academic)->create();
                $fixture->deleted[$key]->delete();
            }

            $fixture->sharedCause = Cause::factory()->create();
            $fixture->national = User::factory()->admin()->withTwoFactor()->create();
            $fixture->partner = User::factory()->partner()->create();

            activity()->event('platform')->log('platform');

            return $fixture;
        });
    }

    /**
     * The fixture's members of one institution.
     *
     * @return list<User>
     */
    public function membersOf(string $key): array
    {
        return [
            $this->admin[$key],
            $this->otherAdmin[$key],
            $this->student[$key],
            $this->teacher[$key],
            $this->pending[$key],
        ];
    }

    /**
     * Signs in as a national administrator viewing one institution (the session choice the middleware reads, and the
     * resolved state for components tested without HTTP middleware).
     */
    public function viewAsNational(Institution $institution): void
    {
        actingAs($this->national);
        session([CurrentInstitution::SESSION_KEY => $institution->id]);
        CurrentInstitution::instance()->viewAs($institution->id);
    }
}

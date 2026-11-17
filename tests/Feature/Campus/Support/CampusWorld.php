<?php

namespace Tests\Feature\Campus\Support;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Initiative;
use App\Models\InitiativeVolunteer;
use App\Models\Institution;
use App\Models\Space;
use App\Models\SpaceMember;
use App\Models\User;
use App\Models\UserBlock;
use App\Support\Community\CommunityAccess;
use App\Support\Institutions\CurrentInstitution;
use App\Support\Messaging\MessagingAccess;

/**
 * Campus fixture of the Phases 5-6 contract §13: institutions A (the primary one) and B, each with
 *
 * - members: an institution administrator; `teacher` (closed inbox) and `openTeacher` (open inbox); `shared` (a
 *   student sharing the space and the event with `teacher`, and the initiative with `openTeacher`), `alone` (a student
 *   sharing nothing) and `blocked` (a student of the space whom `teacher` blocked);
 * - a space owned by `teacher` with `shared` and `blocked` as active members;
 * - a published event organised by `teacher` (capacity 10) where `shared` is registered;
 * - an open initiative supervised by `openTeacher` where `shared` volunteers;
 *
 * plus a national administrator and a partner. Built unrestricted, before anyone signs in.
 */
final class CampusWorld
{
    public Institution $a;

    public Institution $b;

    /** @var array<string, User> */
    public array $admin = [];

    /** @var array<string, User> */
    public array $teacher = [];

    /** @var array<string, User> */
    public array $openTeacher = [];

    /** @var array<string, User> */
    public array $shared = [];

    /** @var array<string, User> */
    public array $alone = [];

    /** @var array<string, User> */
    public array $blocked = [];

    /** @var array<string, Space> */
    public array $space = [];

    /** @var array<string, Event> */
    public array $event = [];

    /** @var array<string, EventRegistration> */
    public array $registration = [];

    /** @var array<string, Initiative> */
    public array $initiative = [];

    public User $national;

    public User $partner;

    public static function create(): self
    {
        $world = CurrentInstitution::instance()->runUnrestricted(function (): self {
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

        app(CommunityAccess::class)->forget();
        app(MessagingAccess::class)->forget();

        return $world;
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
            foreach (['admin', 'teacher', 'openTeacher', 'shared', 'alone', 'blocked'] as $role) {
                $users[$role.'.'.$key] = $this->{$role}[$key];
            }
        }

        return $users;
    }

    private function build(string $key, Institution $institution): void
    {
        $users = User::factory()->forInstitution($institution);

        $this->admin[$key] = $users->institutionAdmin()->withTwoFactor()->create();
        $this->teacher[$key] = $users->teacher()->create();
        $this->openTeacher[$key] = $users->teacher()->create();
        $this->openTeacher[$key]->profile?->update(['open_inbox' => true]);
        $this->shared[$key] = $users->student()->create();
        $this->alone[$key] = $users->student()->create();
        $this->blocked[$key] = $users->student()->create();

        $this->space[$key] = Space::factory()->forInstitution($institution)->ownedBy($this->teacher[$key])->open()->create();

        foreach ([$this->shared[$key], $this->blocked[$key]] as $member) {
            SpaceMember::factory()->create(['space_id' => $this->space[$key]->id, 'user_id' => $member->id]);
        }

        UserBlock::query()->create(['blocker_id' => $this->teacher[$key]->id, 'blocked_id' => $this->blocked[$key]->id]);

        $this->event[$key] = Event::factory()->organisedBy($this->teacher[$key])->published()->withCapacity(10)->create();
        $this->registration[$key] = EventRegistration::factory()->create([
            'event_id' => $this->event[$key]->id,
            'user_id' => $this->shared[$key]->id,
            'status' => RegistrationStatus::Registered,
        ]);

        $this->initiative[$key] = Initiative::factory()->supervisedBy($this->openTeacher[$key])->open()->create();
        InitiativeVolunteer::factory()->create([
            'initiative_id' => $this->initiative[$key]->id,
            'user_id' => $this->shared[$key]->id,
        ]);
    }
}

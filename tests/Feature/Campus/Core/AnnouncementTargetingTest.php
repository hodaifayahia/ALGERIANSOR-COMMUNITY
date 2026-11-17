<?php

use App\Enums\AcademicLevel;
use App\Enums\AnnouncementAudience;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\User;
use App\Support\Announcements\AnnouncementTargeting;
use App\Support\Institutions\CurrentInstitution;
use Tests\Feature\Campus\Support\CampusWorld;

/*
 * Announcement audiences (Phases 5-6 contract §6, ADR P56-H/I): includes(), audienceQuery() and visibleTo() agree.
 */

beforeEach(function (): void {
    $this->world = CampusWorld::create();
    $this->targeting = app(AnnouncementTargeting::class);
});

/**
 * @param  array<string, mixed>  $attributes
 */
function campusAnnouncement(array $attributes = [], ?callable $factory = null): Announcement
{
    return CurrentInstitution::instance()->runUnrestricted(function () use ($attributes, $factory): Announcement {
        $builder = Announcement::factory();

        return ($factory !== null ? $factory($builder) : $builder)->create($attributes);
    });
}

/**
 * @return list<int>
 */
function audienceIds(Announcement $announcement): array
{
    return app(AnnouncementTargeting::class)->audienceQuery($announcement)->pluck('users.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
}

it('reaches the teachers and students of the institution for everyone', function (): void {
    $world = $this->world;
    $announcement = campusAnnouncement();

    expect(audienceIds($announcement))->toEqualCanonicalizing([
        $world->teacher['a']->id, $world->openTeacher['a']->id, $world->shared['a']->id, $world->alone['a']->id, $world->blocked['a']->id,
    ]);
});

it('reaches every institution with a national announcement', function (): void {
    $world = $this->world;
    $announcement = campusAnnouncement(factory: fn ($factory) => $factory->national());

    expect(audienceIds($announcement))->toContain($world->alone['a']->id, $world->alone['b']->id)
        ->not->toContain($world->admin['a']->id, $world->partner->id);
});

it('reaches the chosen roles, partners included', function (): void {
    $world = $this->world;
    $announcement = campusAnnouncement(['audience' => AnnouncementAudience::Role, 'audience_roles' => [Role::Partner->value, Role::InstitutionAdmin->value]], fn ($factory) => $factory->national());

    expect(audienceIds($announcement))->toEqualCanonicalizing([$world->partner->id, $world->admin['a']->id, $world->admin['b']->id]);
});

it('reaches a faculty, a department, levels and a space', function (): void {
    $world = $this->world;
    $profile = $world->alone['a']->profile;
    $profile->update(['level' => AcademicLevel::M1]);

    // The factory picks student levels at random: keep the other students of the fixture out of M1.
    foreach ([$world->shared, $world->blocked, ['b' => $world->alone['b']]] as $students) {
        foreach ($students as $student) {
            $student->profile?->update(['level' => AcademicLevel::L1]);
        }
    }

    expect(audienceIds(campusAnnouncement(['audience' => AnnouncementAudience::Faculty, 'faculty_id' => $profile->faculty_id])))
        ->toContain($world->alone['a']->id)
        ->and(audienceIds(campusAnnouncement(['audience' => AnnouncementAudience::Department, 'department_id' => $profile->department_id])))
        ->toContain($world->alone['a']->id)
        ->and(audienceIds(campusAnnouncement(['audience' => AnnouncementAudience::Level, 'audience_levels' => [AcademicLevel::M1->value]])))
        ->toBe([$world->alone['a']->id])
        ->and(audienceIds(campusAnnouncement([], fn ($factory) => $factory->forSpace($world->space['a']))))
        ->toEqualCanonicalizing([$world->teacher['a']->id, $world->shared['a']->id, $world->blocked['a']->id]);
});

it('includes only active announcements', function (): void {
    $student = $this->world->alone['a'];

    expect($this->targeting->includes($student, campusAnnouncement()))->toBeTrue()
        ->and($this->targeting->includes($student, campusAnnouncement([], fn ($factory) => $factory->scheduled())))->toBeFalse()
        ->and($this->targeting->includes($student, campusAnnouncement([], fn ($factory) => $factory->expired())))->toBeFalse()
        ->and($this->targeting->includes($student, campusAnnouncement([], fn ($factory) => $factory->forInstitution($this->world->b))))->toBeFalse();
});

it('lists for each member exactly the announcements that include them', function (): void {
    $world = $this->world;
    $profile = $world->shared['a']->profile;
    $profile->update(['level' => AcademicLevel::L2]);

    $announcements = collect([
        campusAnnouncement(),
        campusAnnouncement([], fn ($factory) => $factory->national()->urgent()),
        campusAnnouncement([], fn ($factory) => $factory->forInstitution($world->b)),
        campusAnnouncement([], fn ($factory) => $factory->forSpace($world->space['a'])),
        campusAnnouncement([], fn ($factory) => $factory->forSpace($world->space['b'])),
        campusAnnouncement(['audience' => AnnouncementAudience::Level, 'audience_levels' => [AcademicLevel::L2->value]]),
        campusAnnouncement(['audience' => AnnouncementAudience::Faculty, 'faculty_id' => $profile->faculty_id]),
        campusAnnouncement(['audience' => AnnouncementAudience::Role, 'audience_roles' => [Role::Teacher->value]], fn ($factory) => $factory->national()),
        campusAnnouncement(['audience' => AnnouncementAudience::Role, 'audience_roles' => [Role::Partner->value]], fn ($factory) => $factory->national()),
        campusAnnouncement([], fn ($factory) => $factory->scheduled()),
        campusAnnouncement([], fn ($factory) => $factory->expired()),
    ]);

    foreach ($world->everyone() as $label => $user) {
        /** @var User $user */
        $visible = $this->targeting->visibleTo($user)->pluck('announcements.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
        $included = $announcements->filter(fn (Announcement $announcement): bool => $this->targeting->includes($user, $announcement))
            ->map(fn (Announcement $announcement): int => $announcement->id)->sort()->values()->all();

        expect($visible)->toBe($included, "announcements of {$label}");
    }
});

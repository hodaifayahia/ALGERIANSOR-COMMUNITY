<?php

use App\Enums\AnnouncementAudience;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Support\Announcements\AnnouncementTargeting;
use App\Support\Institutions\CurrentInstitution;

/*
 * Faculty and department audiences (ADR P56-I) reach exactly the teachers and students of that faculty/department of
 * the announcement's institution; an expired announcement leaves the member's list.
 */

beforeEach(function (): void {
    $this->targeting = app(AnnouncementTargeting::class);

    CurrentInstitution::instance()->runUnrestricted(function (): void {
        $a = primaryInstitution();
        $b = createInstitution();

        $this->facultyA = Faculty::factory()->forInstitution($a)->create();
        $this->otherFacultyA = Faculty::factory()->forInstitution($a)->create();
        $this->facultyB = Faculty::factory()->forInstitution($b)->create();
        $this->departmentA = Department::factory()->create(['faculty_id' => $this->facultyA->id]);
        $this->siblingDepartmentA = Department::factory()->create(['faculty_id' => $this->facultyA->id]);
        $this->otherDepartmentA = Department::factory()->create(['faculty_id' => $this->otherFacultyA->id]);
        $this->departmentB = Department::factory()->create(['faculty_id' => $this->facultyB->id]);

        $in = fn (Faculty $faculty, Department $department): array => ['faculty_id' => $faculty->id, 'department_id' => $department->id];

        $this->members = [
            'student.department' => createUser(Role::Student, [], $in($this->facultyA, $this->departmentA)),
            'teacher.department' => createUser(Role::Teacher, [], $in($this->facultyA, $this->departmentA)),
            'student.sibling' => createUser(Role::Student, [], $in($this->facultyA, $this->siblingDepartmentA)),
            'student.otherFaculty' => createUser(Role::Student, [], $in($this->otherFacultyA, $this->otherDepartmentA)),
            'teacher.otherFaculty' => createUser(Role::Teacher, [], $in($this->otherFacultyA, $this->otherDepartmentA)),
            'student.otherInstitution' => createUser(Role::Student, ['institution_id' => $b->id], $in($this->facultyB, $this->departmentB)),
            'admin.a' => createUser(Role::InstitutionAdmin),
        ];
    });
});

/**
 * @param  array<string, mixed>  $attributes
 */
function audienceAnnouncement(array $attributes): Announcement
{
    return CurrentInstitution::instance()->runUnrestricted(fn (): Announcement => Announcement::factory()->create($attributes));
}

/**
 * @param  array<string, User>  $members
 * @return list<string>
 */
function audienceLabels(Announcement $announcement, array $members): array
{
    $ids = app(AnnouncementTargeting::class)->audienceQuery($announcement)->pluck('users.id')->map(fn ($id): int => (int) $id)->all();

    return array_keys(array_filter($members, fn (User $member): bool => in_array($member->id, $ids, true)));
}

/**
 * @param  array<string, User>  $members
 * @return list<string>
 */
function seeingLabels(Announcement $announcement, array $members): array
{
    $targeting = app(AnnouncementTargeting::class);

    return array_keys(array_filter($members, fn (User $member): bool => $targeting->visibleTo($member)->whereKey($announcement->id)->exists()));
}

it('reaches exactly the members of the faculty', function (): void {
    $announcement = audienceAnnouncement(['audience' => AnnouncementAudience::Faculty, 'faculty_id' => $this->facultyA->id]);
    $expected = ['student.department', 'teacher.department', 'student.sibling'];

    expect(app(AnnouncementTargeting::class)->audienceQuery($announcement)->count())->toBe(count($expected))
        ->and(audienceLabels($announcement, $this->members))->toEqualCanonicalizing($expected)
        ->and(seeingLabels($announcement, $this->members))->toEqualCanonicalizing($expected);
});

it('reaches exactly the members of the department', function (): void {
    $announcement = audienceAnnouncement(['audience' => AnnouncementAudience::Department, 'department_id' => $this->departmentA->id]);
    $expected = ['student.department', 'teacher.department'];

    expect(app(AnnouncementTargeting::class)->audienceQuery($announcement)->count())->toBe(count($expected))
        ->and(audienceLabels($announcement, $this->members))->toEqualCanonicalizing($expected)
        ->and(seeingLabels($announcement, $this->members))->toEqualCanonicalizing($expected);
});

it('reaches nobody of another institution through a faculty of that institution on an announcement of this one', function (): void {
    $announcement = audienceAnnouncement(['audience' => AnnouncementAudience::Faculty, 'faculty_id' => $this->facultyB->id]);

    expect(audienceLabels($announcement, $this->members))->toBe([])
        ->and(seeingLabels($announcement, $this->members))->toBe([]);
});

it('drops an announcement from the member\'s list once it expires', function (): void {
    $student = $this->members['student.department'];
    $announcement = audienceAnnouncement([
        'audience' => AnnouncementAudience::Department,
        'department_id' => $this->departmentA->id,
        'expires_at' => now()->addDays(2),
    ]);

    expect($this->targeting->visibleTo($student)->pluck('announcements.id')->all())->toContain($announcement->id)
        ->and($this->targeting->includes($student, $announcement))->toBeTrue();

    $this->travel(3)->days();

    expect($this->targeting->visibleTo($student)->pluck('announcements.id')->all())->not->toContain($announcement->id)
        ->and($this->targeting->includes($student, $announcement->fresh()))->toBeFalse();
});

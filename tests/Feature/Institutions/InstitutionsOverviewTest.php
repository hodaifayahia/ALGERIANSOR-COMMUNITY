<?php

namespace Tests\Feature\Institutions;

use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Widgets\InstitutionsOverview;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/**
 * The overview row of an institution.
 *
 * @return array{institution: Institution, url: ?string, members: array<string, int>, total: int, faculties: int, pending: int}
 */
function overviewRow(Institution $institution): array
{
    $row = collect((new InstitutionsOverview)->rows())
        ->first(fn (array $row): bool => $row['institution']->is($institution));

    expect($row)->not->toBeNull();

    return $row;
}

/**
 * Members of an institution, with a profile in one of its faculties (no extra faculty created).
 *
 * @param  array<string, mixed>  $attributes
 */
function memberOf(Institution $institution, Faculty $faculty, string $state, array $attributes = []): User
{
    $academic = ['faculty_id' => $faculty->id, 'department_id' => null];

    $factory = match ($state) {
        'student', 'alumni' => User::factory()->student($academic),
        'teacher' => User::factory()->teacher($academic),
        'staff' => User::factory()->staff($academic),
    };

    $user = $factory->forInstitution($institution)->create($attributes);

    if ($state === 'alumni') {
        $user->profile?->update(['member_type' => MemberType::Alumni, 'graduation_year' => 2025]);
    }

    return $user;
}

it('is shown to national administrators viewing every institution only', function (): void {
    $this->actingAs(User::factory()->admin()->create());

    expect(InstitutionsOverview::canView())->toBeTrue();

    CurrentInstitution::instance()->viewAs(primaryInstitution()->id);

    expect(InstitutionsOverview::canView())->toBeFalse();
});

it('is hidden from everyone else', function (Role $role): void {
    $this->actingAs(createUser($role));

    expect(InstitutionsOverview::canView())->toBeFalse();
})->with([Role::InstitutionAdmin, Role::Teacher, Role::Student, Role::Partner, Role::MediaCell]);

it('counts active members by type, faculties and pending accounts per institution', function (): void {
    $primary = primaryInstitution();
    $beta = createInstitution(['code' => 'UBETA']);
    $primaryFaculty = Faculty::factory()->create();
    $betaFaculty = Faculty::factory()->forInstitution($beta)->create();
    Faculty::factory()->forInstitution($beta)->create();

    memberOf($primary, $primaryFaculty, 'student');
    memberOf($primary, $primaryFaculty, 'student');
    memberOf($primary, $primaryFaculty, 'teacher');
    memberOf($primary, $primaryFaculty, 'alumni');
    memberOf($primary, $primaryFaculty, 'teacher', ['status' => 'pending']);
    memberOf($primary, $primaryFaculty, 'student')->delete();

    memberOf($beta, $betaFaculty, 'student');
    memberOf($beta, $betaFaculty, 'staff');
    memberOf($beta, $betaFaculty, 'staff', ['status' => 'suspended']);
    memberOf($beta, $betaFaculty, 'student', ['status' => 'pending']);
    memberOf($beta, $betaFaculty, 'student', ['status' => 'pending']);

    User::factory()->admin()->create();
    createUser(Role::Partner);

    $this->actingAs(User::factory()->admin()->create());

    expect(overviewRow($primary))->toMatchArray([
        'members' => ['student' => 2, 'teacher' => 1, 'staff' => 0, 'alumni' => 1],
        'total' => 4,
        'faculties' => 1,
        'pending' => 1,
    ])->and(overviewRow($beta))->toMatchArray([
        'members' => ['student' => 1, 'teacher' => 0, 'staff' => 1, 'alumni' => 0],
        'total' => 2,
        'faculties' => 2,
        'pending' => 2,
    ]);
});

it('renders a row per institution with a totals row and links to the institution pages', function (): void {
    $beta = createInstitution([
        'code' => 'UBETA',
        'is_active' => false,
        'name' => ['ar' => 'جامعة بيتا', 'fr' => 'Université Bêta', 'en' => 'Beta University'],
    ]);

    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(InstitutionsOverview::class)
        ->assertOk()
        ->assertSeeText(__('institutions.overview.heading'))
        ->assertSeeText(primaryInstitution()->name)
        ->assertSeeText($beta->name)
        ->assertSeeText('UBETA')
        ->assertSeeText(__('institutions.overview.inactive'))
        ->assertSeeText(__('institutions.overview.totals'))
        ->assertSee('<th scope="row"', false);
});

it('runs the same number of queries whatever the number of institutions', function (): void {
    $this->actingAs(User::factory()->admin()->create());
    $widget = new InstitutionsOverview;

    $countQueries = function () use ($widget): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $widget->rows();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    $widget->rows();
    $withOne = $countQueries();

    foreach (range(1, 4) as $number) {
        $institution = createInstitution();
        $faculty = Faculty::factory()->forInstitution($institution)->create();
        memberOf($institution, $faculty, 'student');
        memberOf($institution, $faculty, 'teacher', ['status' => 'pending']);
    }

    expect($countQueries())->toBe($withOne)
        ->and($withOne)->toBeLessThanOrEqual(4);
});

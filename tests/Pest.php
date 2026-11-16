<?php

use App\Enums\Role;
use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Institution;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

use function Pest\Laravel\actingAs;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Feature tests run on a fresh in-memory database with the roles and
| permissions of config/asr-permissions.php seeded, and without Vite.
| Unit tests are plain PHPUnit tests: only framework-free logic belongs there.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function (): void {
        $this->withoutVite();
        $this->seed(RolesAndPermissionsSeeder::class);
    })
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| Helpers shared by every feature test. Users created here always have
| their role(s) and a profile consistent with their member type.
|
*/

/**
 * Create an active, verified, onboarded user with the given role and a matching profile.
 * Role::Admin creates an institution-less national administrator; Role::InstitutionAdmin an administrator of the
 * primary institution (pass `institution_id` to choose another); Role::Partner a partner account owning a new
 * active organisation (no profile); Role::MediaCell a student who is also in the media cell.
 *
 * @param  array<string, mixed>  $attributes  User attribute overrides
 * @param  array<string, mixed>  $profile  Profile attribute overrides
 */
function createUser(Role $role, array $attributes = [], array $profile = []): User
{
    $factory = User::factory();

    $factory = match ($role) {
        Role::Admin => $factory->admin($profile),
        Role::InstitutionAdmin => $factory->institutionAdmin($profile),
        Role::Teacher => $factory->teacher($profile),
        Role::Student => $factory->student($profile),
        Role::Partner => $factory->partner(),
        Role::MediaCell => $factory->student($profile)->mediaCell(),
    };

    return $factory->create($attributes)->load(['roles', 'profile', 'organizations']);
}

/**
 * A new active institution open to registrations.
 *
 * @param  array<string, mixed>  $attributes
 */
function createInstitution(array $attributes = []): Institution
{
    return Institution::factory()->create($attributes);
}

/**
 * The primary institution (the University of Ghardaïa), created by the migrations.
 */
function primaryInstitution(): Institution
{
    return Institution::primary();
}

/**
 * Create a staff member (student role, member_type staff).
 *
 * @param  array<string, mixed>  $attributes
 * @param  array<string, mixed>  $profile
 */
function createStaff(array $attributes = [], array $profile = []): User
{
    return User::factory()->staff($profile)->create($attributes)->load(['roles', 'profile']);
}

/**
 * Headers the Inertia client sends on a visit: the Inertia flag and the current asset version.
 * Without the version, a GET visit made after `npm run build` (public/build/manifest.json present)
 * would be answered with a 409 asking for a full reload, whatever the route does.
 *
 * @return array<string, string>
 */
function inertiaHeaders(): array
{
    return [
        'X-Inertia' => 'true',
        'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request()),
    ];
}

/**
 * @param  array<string, mixed>  $attributes
 */
function asAdmin(array $attributes = []): User
{
    $user = createUser(Role::Admin, $attributes);
    actingAs($user);

    return $user;
}

/**
 * Sign in as an administrator of an institution (the primary one unless `institution_id` is given).
 *
 * @param  array<string, mixed>  $attributes
 */
function asInstitutionAdmin(array $attributes = []): User
{
    $user = createUser(Role::InstitutionAdmin, $attributes);

    actingAs($user);

    return $user;
}

/**
 * Sign in as a partner (institution-less, owner of a new active organisation).
 *
 * @param  array<string, mixed>  $attributes
 */
function asPartner(array $attributes = []): User
{
    $user = createUser(Role::Partner, $attributes);

    actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function asTeacher(array $attributes = []): User
{
    $user = createUser(Role::Teacher, $attributes);
    actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function asStudent(array $attributes = []): User
{
    $user = createUser(Role::Student, $attributes);
    actingAs($user);

    return $user;
}

/**
 * @param  array<string, mixed>  $attributes
 */
function asStaff(array $attributes = []): User
{
    $user = createStaff($attributes);
    actingAs($user);

    return $user;
}

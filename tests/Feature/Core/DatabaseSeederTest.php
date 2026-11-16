<?php

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use App\Settings\GeneralSettings;
use Carbon\CarbonImmutable;
use Database\Factories\Support\DemoData;
use Database\Seeders\CauseSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Database\Seeders\FacultySeeder;
use Database\Seeders\Support\SeedData;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * @return array<string, User>
 */
function namedDemoAccounts(): array
{
    return User::query()
        ->with(['roles', 'profile'])
        ->whereIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
        ->get()
        ->keyBy('email')
        ->all();
}

it('seeds the demo community with the contract composition', function (): void {
    $this->seed(DatabaseSeeder::class);

    $composition = DemoUserSeeder::COMPOSITION;
    $students = User::query()->whereRelation('profile', 'member_type', MemberType::Student->value);
    $staff = User::query()->whereRelation('profile', 'member_type', MemberType::Staff->value)->role(Role::Student->value);

    expect(User::query()->count())->toBe($composition['admins'] + $composition['teachers'] + $composition['pending_teachers'] + $composition['students'] + $composition['staff'])
        ->and(User::role(Role::Admin->value)->count())->toBe($composition['admins'])
        ->and(User::role(Role::Teacher->value)->active()->count())->toBe($composition['teachers'])
        ->and(User::role(Role::Teacher->value)->pending()->count())->toBe($composition['pending_teachers'])
        ->and($students->count())->toBe($composition['students'])
        ->and($staff->count())->toBe($composition['staff'])
        ->and(User::role(Role::MediaCell->value)->count())->toBe($composition['media_cell'])
        ->and(User::query()->where('status', AccountStatus::Suspended->value)->count())->toBe($composition['suspended']);

    foreach (DemoUserSeeder::STUDENTS_PER_LEVEL as $level => $count) {
        expect(User::query()->whereRelation('profile', 'level', $level)->count())->toBe($count);
    }

    expect(DemoUserSeeder::STUDENTS_PER_LEVEL['l1'])->toBeGreaterThan(DemoUserSeeder::STUDENTS_PER_LEVEL['m1'])
        ->and(User::query()->whereNull('onboarded_at')->count())->toBeLessThan(User::query()->count() / 5);
});

it('creates the named demo accounts with the documented roles and states', function (): void {
    $this->seed(DatabaseSeeder::class);

    $accounts = namedDemoAccounts();
    $email = DemoUserSeeder::NAMED_ACCOUNTS;

    expect($accounts)->toHaveCount(count($email));

    foreach ($accounts as $account) {
        expect(Hash::check(DemoUserSeeder::PASSWORD, $account->password))->toBeTrue()
            ->and($account->hasVerifiedEmail())->toBeTrue()
            ->and($account->profile)->not->toBeNull();
    }

    expect($accounts[$email['admin']]->primaryRole())->toBe(Role::Admin)
        ->and($accounts[$email['admin']]->isActive())->toBeTrue()
        ->and($accounts[$email['teacher']]->primaryRole())->toBe(Role::Teacher)
        ->and($accounts[$email['teacher']]->approved_by)->toBe($accounts[$email['admin']]->id)
        ->and($accounts[$email['student']]->primaryRole())->toBe(Role::Student)
        ->and($accounts[$email['student']]->needsOnboarding())->toBeFalse()
        ->and($accounts[$email['new_student']]->needsOnboarding())->toBeTrue()
        ->and($accounts[$email['new_student']]->profile?->level)->toBe(AcademicLevel::L1)
        ->and($accounts[$email['pending_teacher']]->isPending())->toBeTrue()
        ->and($accounts[$email['pending_teacher']]->primaryRole())->toBe(Role::Teacher)
        ->and($accounts[$email['media']]->primaryRole())->toBe(Role::Student)
        ->and($accounts[$email['media']]->isMediaCell())->toBeTrue()
        ->and($accounts[$email['staff']]->primaryRole())->toBe(Role::Student)
        ->and($accounts[$email['staff']]->profile?->member_type)->toBe(MemberType::Staff);
});

it('gives every student a complete, realistic profile', function (): void {
    $this->seed(DatabaseSeeder::class);

    $students = User::query()
        ->with(['profile.department', 'causes'])
        ->whereRelation('profile', 'member_type', MemberType::Student->value)
        ->get();
    $skills = DemoData::skills();

    expect($students)->toHaveCount(DemoUserSeeder::COMPOSITION['students']);

    foreach ($students as $student) {
        $profile = $student->profile;

        expect($profile?->isComplete())->toBeTrue("Incomplete profile for {$student->email}")
            ->and($profile?->student_id)->toMatch('/^\d{4}47\d{6}$/')
            ->and($profile?->department?->faculty_id)->toBe($profile?->faculty_id)
            ->and($student->email)->toEndWith('@univ-ghardaia.dz')
            ->and($student->name)->not->toBe('')
            ->and($student->name_ar)->toMatch('/\p{Arabic}/u')
            ->and($student->causes->count())->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(5);

        if ($profile?->phone !== null) {
            expect($profile->phone)->toMatch('/^0[567]\d{8}$/');
        }

        foreach ($profile?->skills ?? [] as $skill) {
            expect($skill)->toBeIn($skills);
        }
    }
});

it('spreads registrations over the last twelve months without logging activity', function (): void {
    $this->seed(DatabaseSeeder::class);

    $months = User::query()->pluck('created_at')->map(fn ($createdAt): string => $createdAt->format('Y-m'))->unique();

    expect(User::query()->min('created_at'))->toBeGreaterThanOrEqual(now()->subYear()->subDay()->toDateTimeString())
        ->and(User::query()->max('created_at'))->toBeLessThanOrEqual(now()->toDateTimeString())
        ->and($months->count())->toBeGreaterThanOrEqual(10)
        ->and(Activity::query()->count())->toBe(0);
});

it('registers the first-year students during the current academic year', function (string $now): void {
    $this->travelTo(CarbonImmutable::parse($now));
    $this->seed(DatabaseSeeder::class);

    $academicYearStart = CarbonImmutable::create(DemoData::currentAcademicYear(), 9, 1);
    $registrations = User::query()
        ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
        ->whereRelation('profile', 'level', AcademicLevel::L1->value)
        ->pluck('created_at', 'email');

    expect($registrations)->not->toBeEmpty();

    foreach ($registrations as $email => $createdAt) {
        expect($createdAt->betweenIncluded($academicYearStart, now()))->toBeTrue("{$email} registered on {$createdAt}");
    }
})->with([
    'mid-November' => '2026-11-16 10:00:00',
    'first hours of the academic year' => '2026-09-01 03:00:00',
]);

it('builds every demo e-mail address from the first and family names', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-16 10:00:00'));
    $this->seed(DatabaseSeeder::class);

    $names = DemoData::names();
    $firstNames = array_column([...$names['male_first_names'], ...$names['female_first_names']], 'latin');
    $familyNames = array_column($names['family_names'], 'latin');
    $members = User::query()->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)->get(['name', 'email']);

    expect($members)->not->toBeEmpty();

    foreach ($members as $member) {
        $localParts = [];

        foreach ($firstNames as $first) {
            $family = Str::after($member->name, $first.' ');

            if (str_starts_with($member->name, $first.' ') && in_array($family, $familyNames, true)) {
                $localParts[] = DemoData::emailLocalPart($first, $family);
            }
        }

        expect(preg_replace('/\d+$/', '', Str::before($member->email, '@')))
            ->toBeIn($localParts, "{$member->email} does not match the name {$member->name}");
    }
});

it('keeps master and doctorate students out of the dental-medicine department', function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-16 10:00:00'));
    $this->seed(DatabaseSeeder::class);

    $dentalMedicine = Department::query()->get()->sole(
        fn (Department $department): bool => str_contains(mb_strtolower($department->getTranslation('name', 'fr')), 'médecine dentaire')
    );
    $levels = UserProfile::query()
        ->where('department_id', $dentalMedicine->id)
        ->where('member_type', MemberType::Student->value)
        ->pluck('level');

    expect($levels)->not->toBeEmpty();

    foreach ($levels as $level) {
        expect($level->cycle())->toBe('licence');
    }
});

it('seeds the faculties, departments and causes of the datasets', function (): void {
    $this->seed(DatabaseSeeder::class);

    $faculties = SeedData::list(SeedData::load('faculties.json')['faculties']);
    $causes = SeedData::load('causes.json');
    $departmentCount = array_sum(array_map(fn (array $faculty): int => count($faculty['departments']), $faculties));

    expect(Faculty::query()->count())->toBe(count($faculties))
        ->and(Department::query()->count())->toBe($departmentCount)
        ->and(Faculty::query()->pluck('code')->all())->toEqualCanonicalizing(array_column($faculties, 'code'))
        ->and(Cause::query()->whereNotNull('sdg_number')->count())->toBe(17)
        ->and(Cause::query()->whereNull('sdg_number')->count())->toBe(count($causes['local']));

    foreach ($causes['sdgs'] as $sdg) {
        $cause = Cause::query()->where('sdg_number', $sdg['number'])->sole();

        expect($cause->color)->toBe(strtoupper($sdg['color']))
            ->and($cause->getTranslation('name', 'ar'))->toBe($sdg['name']['ar'])
            ->and($cause->heroicon())->toBeInstanceOf(Heroicon::class);
    }

    expect(Cause::query()->whereNull('sdg_number')->get()->every(fn (Cause $cause): bool => $cause->heroicon() instanceof Heroicon))->toBeTrue()
        ->and(Faculty::query()->whereNull('short_name')->count())->toBe(0);
});

it('re-runs the reference seeders without duplicates or slug changes', function (): void {
    $this->seed([FacultySeeder::class, CauseSeeder::class]);
    $facultySlugs = Faculty::query()->orderBy('id')->pluck('slug', 'code')->all();
    $departmentSlugs = Department::query()->orderBy('id')->pluck('slug', 'code')->all();
    $causeSlugs = Cause::query()->orderBy('id')->pluck('slug')->all();

    $this->seed([FacultySeeder::class, CauseSeeder::class]);

    expect(Faculty::query()->orderBy('id')->pluck('slug', 'code')->all())->toBe($facultySlugs)
        ->and(Department::query()->orderBy('id')->pluck('slug', 'code')->all())->toBe($departmentSlugs)
        ->and(Cause::query()->orderBy('id')->pluck('slug')->all())->toBe($causeSlugs);
});

it('does not seed demo users twice', function (): void {
    $this->seed(DatabaseSeeder::class);
    $count = User::query()->count();

    $this->seed(DemoUserSeeder::class);

    expect(User::query()->count())->toBe($count);
});

it('never seeds demo users in production', function (): void {
    $this->seed([FacultySeeder::class, CauseSeeder::class]);
    $this->app->detectEnvironment(fn (): string => 'production');

    // Called directly: `db:seed` itself would stop at the production confirmation prompt.
    $this->app->make(DemoUserSeeder::class)->run();

    expect(app()->isProduction())->toBeTrue()
        ->and(User::query()->count())->toBe(0);
});

it('skips the demo users when the database seeder runs in production', function (): void {
    $this->app->detectEnvironment(fn (): string => 'production');

    $this->app->make(DatabaseSeeder::class)->__invoke();

    expect(Faculty::query()->count())->toBeGreaterThan(0)
        ->and(Cause::query()->count())->toBeGreaterThan(0)
        ->and(User::query()->count())->toBe(0);
});

it('never seeds demo users outside the local and testing environments', function (string $environment): void {
    $this->seed([FacultySeeder::class, CauseSeeder::class]);
    $this->app->detectEnvironment(fn (): string => $environment);

    $this->app->make(DemoUserSeeder::class)->run();

    expect(app()->environment())->toBe($environment)
        ->and(User::query()->count())->toBe(0);
})->with(['staging', 'demo']);

it('skips the demo users when the database seeder runs outside the local and testing environments', function (string $environment): void {
    $this->app->detectEnvironment(fn (): string => $environment);

    $this->app->make(DatabaseSeeder::class)->__invoke();

    expect(app()->environment())->toBe($environment)
        ->and(Faculty::query()->count())->toBeGreaterThan(0)
        ->and(Cause::query()->count())->toBeGreaterThan(0)
        ->and(User::query()->count())->toBe(0);
})->with(['staging', 'demo']);

it('seeds the demo users when the database seeder runs in the local environment', function (): void {
    $this->app->detectEnvironment(fn (): string => 'local');

    $this->app->make(DatabaseSeeder::class)->__invoke();

    expect(app()->isLocal())->toBeTrue()
        ->and(User::query()->where('email', DemoUserSeeder::NAMED_ACCOUNTS['admin'])->exists())->toBeTrue();
});

it('keeps the default settings after seeding', function (): void {
    $this->seed(DatabaseSeeder::class);

    expect(app(GeneralSettings::class)->translated('site_name', 'ar'))->toBe('منصة المسؤولية الاجتماعية الجزائرية');
});

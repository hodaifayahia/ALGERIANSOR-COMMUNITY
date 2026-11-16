<?php

namespace Database\Seeders;

use App\Enums\AcademicLevel;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * A second, clearly fictional institution (local, testing and demo environments only) that proves isolation and
 * per-institution uniqueness: code DEMO, e-mail domain demo-university.test, faculties FST and FSECG (the same codes
 * as Ghardaïa) with two departments each, an institution administrator, a teacher and 20 students. Password of every
 * account: "password". Skips when the DEMO institution exists. Deterministic (seeded Faker).
 */
class DemoInstitutionSeeder extends Seeder
{
    public const string CODE = 'DEMO';

    public const string EMAIL_DOMAIN = 'demo-university.test';

    public const int FAKER_SEED = 20261117;

    public const int STUDENTS = 20;

    /**
     * @var array<string, string>
     */
    public const array NAMED_ACCOUNTS = [
        'institution_admin' => 'admin@demo-university.test',
        'teacher' => 'teacher@demo-university.test',
    ];

    /**
     * @var array<string, array{name: array<string, string>, short_name: array<string, string>, departments: list<array<string, string>>}>
     */
    private const array FACULTIES = [
        'FST' => [
            'name' => ['ar' => 'كلية العلوم والتكنولوجيا (تجريبية)', 'fr' => 'Faculté des sciences et de la technologie (démo)', 'en' => 'Faculty of Science and Technology (demo)'],
            'short_name' => ['ar' => 'العلوم والتكنولوجيا', 'fr' => 'Sciences et technologie', 'en' => 'Science & Technology'],
            'departments' => [
                ['ar' => 'قسم الإعلام الآلي (تجريبي)', 'fr' => 'Département d’informatique (démo)', 'en' => 'Department of Computer Science (demo)'],
                ['ar' => 'قسم الهندسة المدنية (تجريبي)', 'fr' => 'Département de génie civil (démo)', 'en' => 'Department of Civil Engineering (demo)'],
            ],
        ],
        'FSECG' => [
            'name' => ['ar' => 'كلية العلوم الاقتصادية والتجارية وعلوم التسيير (تجريبية)', 'fr' => 'Faculté des sciences économiques, commerciales et de gestion (démo)', 'en' => 'Faculty of Economics, Commerce and Management (demo)'],
            'short_name' => ['ar' => 'العلوم الاقتصادية', 'fr' => 'Sciences économiques', 'en' => 'Economics'],
            'departments' => [
                ['ar' => 'قسم العلوم الاقتصادية (تجريبي)', 'fr' => 'Département des sciences économiques (démo)', 'en' => 'Department of Economic Sciences (demo)'],
                ['ar' => 'قسم علوم التسيير (تجريبي)', 'fr' => 'Département des sciences de gestion (démo)', 'en' => 'Department of Management Sciences (demo)'],
            ],
        ],
    ];

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoInstitutionSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        if (Institution::withoutGlobalScopes()->where('code', self::CODE)->exists()) {
            $this->command?->info('The demo institution already exists: skipping DemoInstitutionSeeder.');

            return;
        }

        fake()->seed(self::FAKER_SEED);

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            // Cross-institution seeding: write unrestricted, with explicit institution ids.
            CurrentInstitution::instance()->runUnrestricted(function (): void {
                DB::transaction(fn () => $this->seed());
            });
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }

        $this->command?->info('Seeded the demo institution.');
    }

    protected function seed(): void
    {
        $institution = Institution::query()->create([
            'code' => self::CODE,
            'slug' => 'universite-de-demonstration',
            'name' => ['ar' => 'جامعة تجريبية (بيانات تجريبية)', 'fr' => 'Université de démonstration', 'en' => 'Demo University'],
            'short_name' => ['ar' => 'جامعة تجريبية', 'fr' => 'Univ. démo', 'en' => 'Demo Univ.'],
            'city' => ['ar' => 'مدينة تجريبية', 'fr' => 'Ville de démonstration', 'en' => 'Demo City'],
            'email_domains' => [self::EMAIL_DOMAIN],
            'restrict_email_domains' => false,
            'registration_open' => true,
            'teachers_require_approval' => true,
            'staff_require_approval' => false,
            'is_active' => true,
            'sort_order' => 2,
        ]);

        /** @var list<Department> $departments */
        $departments = [];
        $facultyOrder = 0;

        foreach (self::FACULTIES as $code => $data) {
            $faculty = Faculty::query()->create([
                'institution_id' => $institution->getKey(),
                'code' => $code,
                'name' => $data['name'],
                'short_name' => $data['short_name'],
                'sort_order' => ++$facultyOrder,
                'is_active' => true,
            ]);

            foreach ($data['departments'] as $position => $name) {
                $departments[] = Department::query()->create([
                    'faculty_id' => $faculty->getKey(),
                    'code' => sprintf('%s-%02d', $code, $position + 1),
                    'name' => $name,
                    'sort_order' => $position + 1,
                    'is_active' => true,
                ]);
            }
        }

        $profileIn = fn (Department $department): array => [
            'faculty_id' => $department->faculty_id,
            'department_id' => $department->getKey(),
        ];

        User::factory()
            ->forInstitution($institution)
            ->institutionAdmin(['faculty_id' => $departments[2]->faculty_id, 'department_id' => null])
            ->create(['email' => self::NAMED_ACCOUNTS['institution_admin']]);

        User::factory()
            ->forInstitution($institution)
            ->teacher($profileIn($departments[0]))
            ->create(['email' => self::NAMED_ACCOUNTS['teacher']]);

        $levels = [AcademicLevel::L1, AcademicLevel::L2, AcademicLevel::L3, AcademicLevel::M1, AcademicLevel::M2];

        for ($i = 0; $i < self::STUDENTS; $i++) {
            $department = $departments[$i % count($departments)];

            User::factory()
                ->forInstitution($institution)
                ->student($profileIn($department) + ['level' => $levels[$i % count($levels)]])
                ->create(['email' => sprintf('student%02d@%s', $i + 1, self::EMAIL_DOMAIN)]);
        }
    }
}

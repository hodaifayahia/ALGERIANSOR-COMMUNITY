<?php

namespace Database\Seeders;

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Database\Factories\Support\DemoData;
use Faker\Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Activitylog\Support\ActivityLogStatus;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Demo members of the University of Ghardaïa (local, testing and demo environments only): 1 national admin
 * (no institution, D17), 1 institution admin, 15 active + 2 pending teachers, 300 students across faculties and
 * levels (L1–L3 heavier, 2 of them in the media cell, 1 suspended), 30 alumni (graduated 2023–2025, L3/M2) and
 * 25 staff members, with Arabic + Latin names, @univ-ghardaia.dz e-mails, Algerian mobiles, 2–5 causes and curated
 * Arabic skills, registered over the last 12 months (first-year students since 1 September). Deterministic
 * (seeded Faker).
 *
 * Named accounts (password "password"): admin@ (national), institution.admin@, teacher@, student@, newstudent@
 * (not onboarded), pending.teacher@, media@ (student + media_cell), staff@, alumni@ — all @univ-ghardaia.dz.
 */
class DemoUserSeeder extends Seeder
{
    public const string PASSWORD = 'password';

    /**
     * The only environments seeded with demo content (owner decision: demo content in local and demo
     * environments; `testing` for the test suite; `qa` for the QA environment, docs/qa/README.md). Every account
     * shares the documented password, so a staging, preview or production server must never receive them. Every
     * demo seeder checks this list.
     *
     * @var list<string>
     */
    public const array ENVIRONMENTS = ['local', 'testing', 'demo', 'qa'];

    public const int FAKER_SEED = 20261116;

    /**
     * @var array<string, string>
     */
    public const array NAMED_ACCOUNTS = [
        'admin' => 'admin@univ-ghardaia.dz',
        'institution_admin' => 'institution.admin@univ-ghardaia.dz',
        'teacher' => 'teacher@univ-ghardaia.dz',
        'student' => 'student@univ-ghardaia.dz',
        'new_student' => 'newstudent@univ-ghardaia.dz',
        'pending_teacher' => 'pending.teacher@univ-ghardaia.dz',
        'media' => 'media@univ-ghardaia.dz',
        'staff' => 'staff@univ-ghardaia.dz',
        'alumni' => 'alumni@univ-ghardaia.dz',
    ];

    /**
     * Totals, named accounts included.
     *
     * @var array<string, int>
     */
    public const array COMPOSITION = [
        'admins' => 1,
        'institution_admins' => 1,
        'teachers' => 15,
        'pending_teachers' => 2,
        'students' => 300,
        'alumni' => 30,
        'staff' => 25,
        'media_cell' => 2,
        'suspended' => 1,
    ];

    /**
     * Graduation years of the demo alumni (the named alumnus graduated in 2025).
     *
     * @var list<int>
     */
    public const array ALUMNI_GRADUATION_YEARS = [2023, 2024, 2025];

    /**
     * Students per level (sums to COMPOSITION['students']).
     *
     * @var array<string, int>
     */
    public const array STUDENTS_PER_LEVEL = [
        'l1' => 90,
        'l2' => 75,
        'l3' => 60,
        'm1' => 36,
        'm2' => 27,
        'phd' => 12,
    ];

    /**
     * Relative size of each faculty (FSECG leads the programme and is the largest).
     *
     * @var array<string, int>
     */
    private const array FACULTY_WEIGHTS = [
        'FSECG' => 25,
        'FST' => 18,
        'FSSH' => 18,
        'FDSP' => 15,
        'FLL' => 12,
        'FSNV' => 12,
    ];

    /**
     * Bio templates per gender and member type ({department}, {faculty} and {cause} are replaced).
     *
     * @var array<string, list<string>>
     */
    private const array BIOS = [
        'student.male' => [
            'طالب في {department}، أؤمن بأن التغيير يبدأ بخطوات صغيرة داخل الجامعة وفي الحي.',
            'مهتم بقضية «{cause}»، وأسعى إلى تحويل الأفكار إلى مبادرات ميدانية في غرداية.',
            'أحب العمل ضمن فريق، وأبحث عن فرص تطوعية تخدم مجتمعي المحلي.',
        ],
        'student.female' => [
            'طالبة في {department}، أؤمن بأن التغيير يبدأ بخطوات صغيرة داخل الجامعة وفي الحي.',
            'مهتمة بقضية «{cause}»، وأسعى إلى تحويل الأفكار إلى مبادرات ميدانية في غرداية.',
            'أحب العمل ضمن فريق، وأبحث عن فرص تطوعية تخدم مجتمعي المحلي.',
        ],
        'teacher.male' => [
            'أستاذ في {department}، أرافق الطلبة في مشاريع المسؤولية الاجتماعية والعمل الميداني.',
            'أستاذ باحث مهتم بقضية «{cause}» وبربط التكوين الجامعي بحاجات المجتمع المحلي.',
        ],
        'teacher.female' => [
            'أستاذة في {department}، أرافق الطلبة في مشاريع المسؤولية الاجتماعية والعمل الميداني.',
            'أستاذة باحثة مهتمة بقضية «{cause}» وبربط التكوين الجامعي بحاجات المجتمع المحلي.',
        ],
        'staff.male' => [
            'موظف في {faculty}، أساهم في تنظيم الأنشطة الطلابية ودعم المبادرات التطوعية.',
        ],
        'staff.female' => [
            'موظفة في {faculty}، أساهم في تنظيم الأنشطة الطلابية ودعم المبادرات التطوعية.',
        ],
        'alumni.male' => [
            'خرّيج {department}، ما زلت أتابع مبادرات المسؤولية الاجتماعية في الجامعة وأرغب في مرافقة الطلبة الجدد.',
            'تخرّجت وما زالت قضية «{cause}» تشغلني، وأحرص على نقل تجربتي إلى زملائي في غرداية.',
        ],
        'alumni.female' => [
            'خرّيجة {department}، ما زلت أتابع مبادرات المسؤولية الاجتماعية في الجامعة وأرغب في مرافقة الطالبات الجدد.',
            'تخرّجت وما زالت قضية «{cause}» تشغلني، وأحرص على نقل تجربتي إلى زميلاتي في غرداية.',
        ],
    ];

    private int $primaryInstitutionId;

    private Generator $faker;

    private CarbonImmutable $now;

    /** Start year of the current academic year: first-year students enrolled (and registered) in it. */
    private int $academicYear;

    private string $passwordHash;

    /** @var Collection<int, Faculty> */
    private Collection $faculties;

    /** @var Collection<int, Cause> */
    private Collection $causes;

    /** @var array<string, RoleModel> */
    private array $roles = [];

    /** @var array<string, true> */
    private array $usedEmails = [];

    private int $employeeSequence = 0;

    private ?User $admin = null;

    public function run(): void
    {
        if (! app()->environment(self::ENVIRONMENTS)) {
            $this->command?->warn(sprintf(
                'DemoUserSeeder skipped: demo accounts are only seeded in the %s environments.',
                implode(', ', self::ENVIRONMENTS),
            ));

            return;
        }

        // E-mail addresses are unique platform-wide: look the account up without the institution scope.
        if (User::withoutInstitutionScope()->withTrashed()->where('email', self::NAMED_ACCOUNTS['admin'])->exists()) {
            $this->command?->info('Demo users already exist: skipping DemoUserSeeder.');

            return;
        }

        $this->prepare();

        if (! DemoData::usesNamesDataset()) {
            $this->command?->warn('database/data/names.json is missing or invalid: demo users use the built-in fallback names.');
        }

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            // National admins have no institution and demo members belong to the primary one: write unrestricted.
            CurrentInstitution::instance()->runUnrestricted(function (): void {
                DB::transaction(function (): void {
                    $this->seedNamedAccounts();
                    $this->seedTeachers();
                    $this->seedStudents();
                    $this->seedAlumni();
                    $this->seedStaff();
                });
            });
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }

        $this->command?->info(sprintf('Seeded %d demo users.', User::withoutInstitutionScope()->count()));
    }

    protected function prepare(): void
    {
        $this->faker = fake();
        $this->faker->seed(self::FAKER_SEED);
        $this->now = CarbonImmutable::now();
        $this->academicYear = DemoData::currentAcademicYear();
        $this->passwordHash = Hash::make(self::PASSWORD);
        $this->primaryInstitutionId = Institution::primaryId();

        $this->faculties = Faculty::withoutInstitutionScope()
            ->where('institution_id', $this->primaryInstitutionId)
            ->with(['departments' => fn ($query) => $query->ordered()])
            ->ordered()
            ->get();
        $this->causes = Cause::withoutInstitutionScope()
            ->where(fn ($query) => $query->whereNull('institution_id')->orWhere('institution_id', $this->primaryInstitutionId))
            ->active()
            ->ordered()
            ->get();

        if ($this->faculties->isEmpty() || $this->causes->isEmpty()) {
            throw new RuntimeException('Run FacultySeeder and CauseSeeder before DemoUserSeeder.');
        }

        $guard = (string) config('asr-permissions.guard', 'web');

        foreach (Role::cases() as $role) {
            /** @var RoleModel $model */
            $model = RoleModel::findOrCreate($role->value, $guard);
            $this->roles[$role->value] = $model;
        }
    }

    protected function seedNamedAccounts(): void
    {
        $programmeStart = $this->now->subYear()->startOfDay()->addHours(9);

        // National administrator: no institution and no university profile (D17).
        $this->admin = $this->createMember([
            'email' => self::NAMED_ACCOUNTS['admin'],
            'person' => ['name' => 'Slimane Hadj Brahim', 'name_ar' => 'سليمان حاج إبراهيم', 'gender' => 'male'],
            'role' => Role::Admin,
            'member_type' => MemberType::Staff,
            'without_institution' => true,
            'created_at' => $programmeStart,
        ]);

        $this->createMember([
            'email' => self::NAMED_ACCOUNTS['institution_admin'],
            'person' => ['name' => 'Khadidja Bouameur', 'name_ar' => 'خديجة بوعامر', 'gender' => 'female'],
            'role' => Role::InstitutionAdmin,
            'member_type' => MemberType::Staff,
            'faculty' => $this->faculty('FSECG'),
            'without_department' => true,
            'created_at' => $programmeStart->addDay(),
        ]);

        $this->createMember([
            'email' => self::NAMED_ACCOUNTS['teacher'],
            'person' => ['name' => 'Amina Bensalem', 'name_ar' => 'أمينة بن سالم', 'gender' => 'female'],
            'role' => Role::Teacher,
            'member_type' => MemberType::Teacher,
            'faculty' => $faculty = $this->faculty('FSECG'),
            'department' => $this->department($faculty, 'gestion'),
            'created_at' => $programmeStart->addDays(2),
        ]);

        $this->createMember([
            'email' => self::NAMED_ACCOUNTS['student'],
            'person' => ['name' => 'Youcef Bahmed', 'name_ar' => 'يوسف باحمد', 'gender' => 'male'],
            'role' => Role::Student,
            'member_type' => MemberType::Student,
            'level' => AcademicLevel::L3,
            'faculty' => $faculty = $this->faculty('FSECG'),
            'department' => $this->department($faculty, 'sciences économiques'),
            'created_at' => $programmeStart->addDays(5),
        ]);

        $this->createMember([
            'email' => self::NAMED_ACCOUNTS['new_student'],
            'person' => ['name' => 'Sarah Kacemi', 'name_ar' => 'سارة قاسمي', 'gender' => 'female'],
            'role' => Role::Student,
            'member_type' => MemberType::Student,
            'level' => AcademicLevel::L1,
            'faculty' => $this->faculty('FST'),
            'onboarded' => false,
            'created_at' => $this->now->subDays(2)->setTime(18, 30),
        ]);

        $this->createMember([
            'email' => self::NAMED_ACCOUNTS['pending_teacher'],
            'person' => ['name' => 'Abdelkader Zerrouki', 'name_ar' => 'عبد القادر زروقي', 'gender' => 'male'],
            'role' => Role::Teacher,
            'member_type' => MemberType::Teacher,
            'faculty' => $faculty = $this->faculty('FLL'),
            'department' => $this->department($faculty, 'anglaise'),
            'status' => AccountStatus::Pending,
            'onboarded' => false,
            'created_at' => $this->now->subDays(3)->setTime(10, 15),
        ]);

        $this->createMember([
            'email' => self::NAMED_ACCOUNTS['media'],
            'person' => ['name' => 'Meriem Daddi Addoun', 'name_ar' => 'مريم دادي عدون', 'gender' => 'female'],
            'role' => Role::Student,
            'media_cell' => true,
            'member_type' => MemberType::Student,
            'level' => AcademicLevel::M1,
            'faculty' => $faculty = $this->faculty('FSSH'),
            'department' => $this->department($faculty, 'communication'),
            'created_at' => $programmeStart->addDays(7),
        ]);

        $this->createMember([
            'email' => self::NAMED_ACCOUNTS['staff'],
            'person' => ['name' => 'Brahim Belhadj', 'name_ar' => 'إبراهيم بالحاج', 'gender' => 'male'],
            'role' => Role::Student,
            'member_type' => MemberType::Staff,
            'faculty' => $faculty = $this->faculty('FSECG'),
            'department' => $this->department($faculty, 'commerciales'),
            'created_at' => $programmeStart->addDays(9),
        ]);

        $this->createMember([
            'email' => self::NAMED_ACCOUNTS['alumni'],
            'person' => ['name' => 'Nour El Houda Benmansour', 'name_ar' => 'نور الهدى بن منصور', 'gender' => 'female'],
            'role' => Role::Student,
            'member_type' => MemberType::Alumni,
            'level' => AcademicLevel::M2,
            'graduation_year' => 2025,
            'faculty' => $faculty = $this->faculty('FSECG'),
            'department' => $this->department($faculty, 'sciences économiques'),
            'created_at' => $programmeStart->addDays(11),
        ]);
    }

    /**
     * Former students (ADR-045): level L3 or M2 kept as history, graduated 2023–2025 by the national admin.
     */
    protected function seedAlumni(): void
    {
        for ($i = 1; $i < self::COMPOSITION['alumni']; $i++) {
            /** @var int $year */
            $year = $this->faker->randomElement(self::ALUMNI_GRADUATION_YEARS);

            $this->createMember([
                'role' => Role::Student,
                'member_type' => MemberType::Alumni,
                'level' => $this->faker->boolean(55) ? AcademicLevel::M2 : AcademicLevel::L3,
                'graduation_year' => $year,
                'onboarded' => true,
            ]);
        }
    }

    protected function seedTeachers(): void
    {
        for ($i = 1; $i < self::COMPOSITION['teachers']; $i++) {
            $this->createMember(['role' => Role::Teacher, 'member_type' => MemberType::Teacher]);
        }

        for ($i = 1; $i < self::COMPOSITION['pending_teachers']; $i++) {
            $this->createMember([
                'role' => Role::Teacher,
                'member_type' => MemberType::Teacher,
                'status' => AccountStatus::Pending,
                'verified' => false,
                'onboarded' => false,
                'created_at' => $this->now->subHours($this->faker->numberBetween(5, 30)),
            ]);
        }
    }

    protected function seedStudents(): void
    {
        $levels = [];

        foreach (self::STUDENTS_PER_LEVEL as $level => $count) {
            $levels = array_merge($levels, array_fill(0, $count, AcademicLevel::from($level)));
        }

        // The named students (L3, L1, M1) are part of the totals.
        foreach ([AcademicLevel::L3, AcademicLevel::L1, AcademicLevel::M1] as $namedLevel) {
            $key = array_search($namedLevel, $levels, true);

            if ($key !== false) {
                unset($levels[$key]);
            }
        }

        /** @var list<AcademicLevel> $levels */
        $levels = $this->faker->shuffleArray(array_values($levels));
        $extraMediaCell = self::COMPOSITION['media_cell'] - 1;
        $suspended = self::COMPOSITION['suspended'];

        foreach ($levels as $index => $level) {
            $isSuspended = $index < $suspended;
            $isMediaCell = ! $isSuspended && $index < $suspended + $extraMediaCell;

            $this->createMember([
                'role' => Role::Student,
                'member_type' => MemberType::Student,
                'level' => $level,
                'media_cell' => $isMediaCell,
                'status' => $isSuspended ? AccountStatus::Suspended : AccountStatus::Active,
                'onboarded' => ($isSuspended || $isMediaCell) ? true : null,
            ]);
        }
    }

    protected function seedStaff(): void
    {
        for ($i = 1; $i < self::COMPOSITION['staff']; $i++) {
            $this->createMember(['role' => Role::Student, 'member_type' => MemberType::Staff]);
        }
    }

    /**
     * @param  array{
     *     email?: string,
     *     person?: array{name: string, name_ar: string, gender: 'male'|'female', email_local_part?: string},
     *     role: Role,
     *     media_cell?: bool,
     *     member_type: MemberType,
     *     level?: AcademicLevel|null,
     *     faculty?: Faculty,
     *     department?: Department|null,
     *     without_department?: bool,
     *     without_institution?: bool,
     *     graduation_year?: int,
     *     status?: AccountStatus,
     *     verified?: bool,
     *     onboarded?: bool|null,
     *     created_at?: CarbonImmutable,
     * }  $spec
     */
    protected function createMember(array $spec): User
    {
        $person = $spec['person'] ?? $this->randomPerson();
        $memberType = $spec['member_type'];
        $hasStudentRecord = in_array($memberType, [MemberType::Student, MemberType::Alumni], true);
        $level = $hasStudentRecord ? ($spec['level'] ?? AcademicLevel::L1) : null;
        $withoutInstitution = $spec['without_institution'] ?? false;
        $status = $spec['status'] ?? AccountStatus::Active;
        $createdAt = $spec['created_at'] ?? $this->randomRegistrationDate($level);
        $verifiedAt = ($spec['verified'] ?? true) ? $this->after($createdAt, 3, 180) : null;
        $onboarded = $spec['onboarded'] ?? ($status !== AccountStatus::Pending && $this->faker->boolean(92));
        $onboardedAt = $onboarded && $verifiedAt !== null ? $this->after($verifiedAt, 2, 90) : null;
        $isNamed = isset($spec['email']);
        $lastLoginAt = (! $isNamed && $verifiedAt !== null && $status->canSignIn() && $this->faker->boolean(92))
            ? $this->between($onboardedAt ?? $verifiedAt, $this->now)
            : null;
        $approvedAt = $status === AccountStatus::Active && $spec['role'] === Role::Teacher
            ? $this->after($createdAt, 600, 4320)
            : null;

        $user = User::query()->forceCreate([
            'institution_id' => $withoutInstitution ? null : $this->primaryInstitutionId,
            'name' => $person['name'],
            'name_ar' => $person['name_ar'],
            'email' => $spec['email'] ?? $this->uniqueEmail($person),
            'email_verified_at' => $verifiedAt,
            'password' => $this->passwordHash,
            'status' => $status,
            'status_reason' => $status === AccountStatus::Suspended ? 'مخالفة متكررة لميثاق المجتمع (حساب تجريبي).' : null,
            'status_changed_at' => $status === AccountStatus::Suspended ? $this->between($createdAt, $this->now) : $approvedAt,
            'approved_at' => $approvedAt,
            'approved_by' => $approvedAt !== null ? $this->admin?->getKey() : null,
            'locale' => $isNamed ? Locale::Ar : $this->randomLocale(),
            'last_login_at' => $lastLoginAt,
            'onboarded_at' => $onboardedAt,
            'privacy_consent_at' => $createdAt,
            'terms_accepted_at' => $createdAt,
            'consent_version' => config('asr.privacy.consent_version'),
            'remember_token' => Str::random(10),
            'created_at' => $createdAt,
            'updated_at' => $lastLoginAt ?? $onboardedAt ?? $verifiedAt ?? $createdAt,
        ]);

        $user->assignRole($this->roles[$spec['role']->value]);

        if ($spec['media_cell'] ?? false) {
            $user->assignRole($this->roles[Role::MediaCell->value]);
        }

        // Institution-less members (national admins) have no university profile and no causes.
        if ($withoutInstitution) {
            return $user;
        }

        $faculty = $spec['faculty'] ?? $this->randomFaculty();
        $department = ($spec['without_department'] ?? false)
            ? null
            : ($spec['department'] ?? $this->randomDepartment($faculty, $level, $memberType));
        $causes = $this->randomCauses();
        $graduationYear = $memberType === MemberType::Alumni
            ? ($spec['graduation_year'] ?? (int) $this->now->subYear()->year)
            : null;

        $user->profile()->forceCreate([
            'member_type' => $memberType,
            'level' => $level,
            'student_id' => $hasStudentRecord
                ? DemoData::studentId(DemoData::enrolmentYear($level, $graduationYear !== null ? $graduationYear - 1 : $this->academicYear), $this->faker->unique()->numberBetween(1_000, 999_999))
                : null,
            'employee_id' => $hasStudentRecord
                ? null
                : DemoData::employeeId($memberType === MemberType::Teacher, ++$this->employeeSequence + 120),
            'faculty_id' => $faculty->getKey(),
            'department_id' => $department?->getKey(),
            'phone' => $this->faker->boolean(70) ? DemoData::mobile($this->faker) : null,
            'bio' => $this->faker->boolean(55) ? $this->bio($person['gender'], $memberType, $faculty, $department, $causes) : null,
            'skills' => $this->faker->boolean(92) ? DemoData::randomSkills($this->faker, 2, 5) : null,
            'visibility' => $this->randomVisibility(),
            'graduation_year' => $graduationYear,
            // When the graduation was recorded on the platform (the year is the academic fact).
            'graduated_at' => $graduationYear !== null ? $this->between($createdAt, $this->now) : null,
            'graduated_by' => $graduationYear !== null ? $this->admin?->getKey() : null,
            'created_at' => $createdAt,
            'updated_at' => $onboardedAt ?? $createdAt,
        ]);

        $pivotDate = $onboardedAt ?? $createdAt;
        $user->causes()->attach(
            $causes->mapWithKeys(fn (Cause $cause): array => [$cause->getKey() => ['created_at' => $pivotDate]])->all()
        );

        return $user;
    }

    /**
     * The e-mail local part is built from the separate name parts: first and family names can both
     * contain spaces ("Salah Eddine", "Oulad Hadj Youcef").
     *
     * @return array{name: string, name_ar: string, gender: 'male'|'female', email_local_part: string}
     */
    protected function randomPerson(): array
    {
        $person = DemoData::person($this->faker);

        return [
            'name' => $person['name'],
            'name_ar' => $person['name_ar'],
            'gender' => $person['gender'],
            'email_local_part' => DemoData::emailLocalPart($person['first']['latin'], $person['family']['latin']),
        ];
    }

    /**
     * `first.family@univ-ghardaia.dz`, with a number appended when already taken.
     *
     * @param  array{name: string, name_ar: string, gender: string, email_local_part?: string}  $person
     */
    protected function uniqueEmail(array $person): string
    {
        if (isset($person['email_local_part'])) {
            $localPart = $person['email_local_part'];
        } else {
            [$first, $family] = array_pad(explode(' ', $person['name'], 2), 2, '');
            $localPart = DemoData::emailLocalPart($first, $family);
        }

        $candidate = $localPart;

        for ($suffix = 2; isset($this->usedEmails[$candidate]) || in_array($candidate, ['admin', 'institution.admin', 'teacher', 'student', 'newstudent', 'pending.teacher', 'media', 'staff', 'alumni'], true); $suffix++) {
            $candidate = $localPart.$suffix;
        }

        $this->usedEmails[$candidate] = true;

        return DemoData::email($candidate);
    }

    protected function faculty(string $code): Faculty
    {
        return $this->faculties->firstWhere('code', $code) ?? $this->randomFaculty();
    }

    /**
     * The specialised department of the faculty whose French name contains the needle, else a random one.
     */
    protected function department(Faculty $faculty, string $frenchNeedle): ?Department
    {
        $needle = mb_strtolower($frenchNeedle);

        $match = $faculty->departments->first(
            fn (Department $department): bool => ! $this->isCommonCore($department)
                && str_contains(mb_strtolower((string) $department->getTranslation('name', Locale::Fr->value, false)), $needle)
        );

        return $match ?? $this->randomDepartment($faculty, null, MemberType::Teacher);
    }

    protected function randomFaculty(): Faculty
    {
        $total = 0;
        $weights = [];

        foreach ($this->faculties as $index => $faculty) {
            $weights[$index] = self::FACULTY_WEIGHTS[$faculty->code] ?? 10;
            $total += $weights[$index];
        }

        $pick = $this->faker->numberBetween(1, $total);

        foreach ($weights as $index => $weight) {
            $pick -= $weight;

            if ($pick <= 0) {
                return $this->faculties[$index];
            }
        }

        return $this->faculties->first();
    }

    /**
     * First-year students of faculties with a common-core department belong to it;
     * everyone else belongs to one of the specialised departments. Master and doctorate
     * students never belong to a department outside the LMD system.
     */
    protected function randomDepartment(Faculty $faculty, ?AcademicLevel $level, MemberType $memberType): ?Department
    {
        $departments = $faculty->departments;

        if ($departments->isEmpty()) {
            return null;
        }

        $commonCore = $departments->filter(fn (Department $department): bool => $this->isCommonCore($department));

        $hasStudentRecord = in_array($memberType, [MemberType::Student, MemberType::Alumni], true);

        if ($hasStudentRecord && $level === AcademicLevel::L1 && $commonCore->isNotEmpty()) {
            return $commonCore->first();
        }

        $specialised = $departments->reject(fn (Department $department): bool => $this->isCommonCore($department))->values();

        if ($hasStudentRecord && $level !== null && $level->cycle() !== 'licence') {
            $specialised = $specialised->reject(fn (Department $department): bool => $this->isOutsideLmd($department))->values();
        }

        $pool = $specialised->isNotEmpty() ? $specialised : $departments->values();

        return $pool[$this->faker->numberBetween(0, $pool->count() - 1)];
    }

    protected function isCommonCore(Department $department): bool
    {
        $french = mb_strtolower((string) $department->getTranslation('name', Locale::Fr->value, false));
        $arabic = (string) $department->getTranslation('name', Locale::Ar->value, false);

        return str_contains($french, 'tronc commun')
            || str_contains($arabic, 'التعليم المشترك')
            || str_contains($arabic, 'الجذع المشترك');
    }

    /**
     * Dental medicine is a medical-sciences programme outside the LMD system (licence, master, doctorate),
     * hosted by FSNV since 2024–25 (database/data/faculties.json): it has no master or doctorate students.
     */
    protected function isOutsideLmd(Department $department): bool
    {
        $french = mb_strtolower((string) $department->getTranslation('name', Locale::Fr->value, false));
        $arabic = (string) $department->getTranslation('name', Locale::Ar->value, false);

        return str_contains($french, 'médecine dentaire') || str_contains($arabic, 'طب الأسنان');
    }

    /**
     * @return Collection<int, Cause>
     */
    protected function randomCauses(): Collection
    {
        $count = min($this->causes->count(), $this->faker->numberBetween(2, 5));

        /** @var list<int> $ids */
        $ids = array_values($this->faker->randomElements($this->causes->modelKeys(), $count));

        // Eloquent's only() filters by primary key.
        return $this->causes->only($ids)->values();
    }

    /**
     * @param  Collection<int, Cause>  $causes
     */
    protected function bio(string $gender, MemberType $memberType, Faculty $faculty, ?Department $department, Collection $causes): string
    {
        /** @var string $template */
        $template = $this->faker->randomElement(self::BIOS[$memberType->value.'.'.$gender] ?? self::BIOS['student.male']);
        $cause = $causes->first();

        $facultyName = (string) $faculty->getTranslation('name', Locale::Ar->value);
        $causeName = $cause !== null
            ? ((string) $cause->getTranslation('short_name', Locale::Ar->value, false) ?: (string) $cause->getTranslation('name', Locale::Ar->value))
            : 'العمل التطوعي';

        return strtr($template, [
            '{department}' => $department !== null ? (string) $department->getTranslation('name', Locale::Ar->value) : $facultyName,
            '{faculty}' => $facultyName,
            '{cause}' => $causeName,
        ]);
    }

    protected function randomLocale(): Locale
    {
        $pick = $this->faker->numberBetween(1, 100);

        return match (true) {
            $pick <= 75 => Locale::Ar,
            $pick <= 93 => Locale::Fr,
            default => Locale::En,
        };
    }

    protected function randomVisibility(): ProfileVisibility
    {
        $pick = $this->faker->numberBetween(1, 100);

        return match (true) {
            $pick <= 70 => ProfileVisibility::Platform,
            $pick <= 92 => ProfileVisibility::Public,
            default => ProfileVisibility::Private,
        };
    }

    /**
     * A registration date within the last 12 months, busier at the start of the academic year
     * (September–November). First-year students enrolled this academic year, so they registered
     * after 1 September.
     */
    protected function randomRegistrationDate(?AcademicLevel $level = null): CarbonImmutable
    {
        $start = $this->now->subYear()->addDays(10);
        $end = $this->now->subHours(6);

        if ($level === AcademicLevel::L1) {
            $start = $start->max($this->now->setDate($this->academicYear, 9, 1)->startOfDay());
            // Early on 1 September the start passes the end, which Faker's dateTimeBetween() rejects.
            $end = $end->max($start);
        }

        do {
            $date = CarbonImmutable::instance($this->faker->dateTimeBetween($start->toDateTime(), $end->toDateTime()));
            $weight = match ($date->month) {
                9, 10 => 3,
                11 => 2,
                default => 1,
            };
        } while ($this->faker->numberBetween(1, 3) > $weight);

        return $date;
    }

    protected function after(CarbonImmutable $moment, int $minMinutes, int $maxMinutes): CarbonImmutable
    {
        $date = $moment->addMinutes($this->faker->numberBetween($minMinutes, $maxMinutes));

        return $date->greaterThan($this->now) ? $this->now : $date;
    }

    protected function between(CarbonImmutable $from, CarbonImmutable $to): CarbonImmutable
    {
        if ($from->greaterThanOrEqualTo($to)) {
            return $to;
        }

        return CarbonImmutable::instance($this->faker->dateTimeBetween($from->toDateTime(), $to->toDateTime()));
    }
}

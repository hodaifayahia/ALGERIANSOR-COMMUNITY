<?php

namespace Database\Factories;

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\OrganizationMemberRole;
use App\Enums\Role;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\Organization;
use App\Models\User;
use App\Models\UserProfile;
use App\Support\Institutions\CurrentInstitution;
use Database\Factories\Support\DemoData;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\RecoveryCode;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Default state: an active, verified, onboarded member of the primary institution without any role or profile.
 * Role states (admin/institutionAdmin/teacher/student/staff/alumni/mediaCell) also create a consistent profile
 * whose faculty belongs to the user's institution; partner() creates no profile.
 *
 * Institution-less states (national administrators, partners) are created inside
 * CurrentInstitution::runUnrestricted(), so a national admin switched to an institution can create them.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Whether the state creates an institution-less user (created unrestricted).
     */
    protected bool $createsWithoutInstitution = false;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $person = DemoData::person(fake());
        $localPart = DemoData::emailLocalPart($person['first']['latin'], $person['family']['latin']);

        return [
            'institution_id' => fn (): int => Institution::primaryId(),
            'name' => $person['name'],
            'name_ar' => $person['name_ar'],
            'email' => DemoData::email($localPart.'.'.fake()->unique()->numberBetween(100, 9_999_999)),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'status' => AccountStatus::Active,
            'locale' => Locale::Ar,
            'onboarded_at' => now(),
            'privacy_consent_at' => now(),
            'terms_accepted_at' => now(),
            'consent_version' => config('asr.privacy.consent_version'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Institution-less users are created unrestricted (contract §4.1).
     *
     * @param  (callable(array<string, mixed>): array<string, mixed>)|array<string, mixed>  $attributes
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        if (! $this->createsWithoutInstitution) {
            return parent::create($attributes, $parent);
        }

        return CurrentInstitution::instance()->runUnrestricted(fn () => parent::create($attributes, $parent));
    }

    /**
     * National administrator (admin panel, every institution; contract D17): no institution.
     * Profile: staff member without faculty.
     *
     * @param  array<string, mixed>  $profile  Profile attribute overrides
     */
    public function admin(array $profile = []): static
    {
        return $this->withPrimaryRole(Role::Admin, MemberType::Staff, $profile)->national();
    }

    /**
     * Administrator of one institution (admin panel, restricted to it). Profile: staff member.
     *
     * @param  array<string, mixed>  $profile  Profile attribute overrides
     */
    public function institutionAdmin(array $profile = []): static
    {
        return $this->withPrimaryRole(Role::InstitutionAdmin, MemberType::Staff, $profile);
    }

    /**
     * Teacher (teacher panel). Profile: teacher with an employee id.
     *
     * @param  array<string, mixed>  $profile  Profile attribute overrides
     */
    public function teacher(array $profile = []): static
    {
        return $this->withPrimaryRole(Role::Teacher, MemberType::Teacher, $profile);
    }

    /**
     * Student (student panel). Profile: student with level and student id.
     *
     * @param  array<string, mixed>  $profile  Profile attribute overrides
     */
    public function student(array $profile = []): static
    {
        return $this->withPrimaryRole(Role::Student, MemberType::Student, $profile);
    }

    /**
     * Staff member: student primary role (participant panel) with `member_type = staff`.
     *
     * @param  array<string, mixed>  $profile  Profile attribute overrides
     */
    public function staff(array $profile = []): static
    {
        return $this->withPrimaryRole(Role::Student, MemberType::Staff, $profile);
    }

    /**
     * Graduated student (ADR-045): student role and panel, alumni profile (level M2, graduation fields).
     */
    public function alumni(?int $graduationYear = null): static
    {
        return $this->withPrimaryRole(Role::Student, MemberType::Alumni, array_filter([
            'level' => AcademicLevel::M2,
            'graduation_year' => $graduationYear,
        ], fn (mixed $value): bool => $value !== null));
    }

    /**
     * Partner account (ADR-044): partner role, no institution, no profile, owner of the organisation
     * (a new active organisation when none is given).
     */
    public function partner(?Organization $organization = null): static
    {
        return $this->national()->afterCreating(function (User $user) use ($organization): void {
            $this->assignOnlyPrimaryRole($user, Role::Partner);

            $organization ??= Organization::factory()->create();
            $organization->members()->syncWithoutDetaching([
                $user->getKey() => ['role' => OrganizationMemberRole::Owner->value],
            ]);

            $user->unsetRelation('organizations');
        });
    }

    /**
     * No institution (national administrators and partners), created unrestricted.
     */
    public function national(): static
    {
        $factory = $this->state(fn (array $attributes): array => [
            'institution_id' => null,
        ]);
        $factory->createsWithoutInstitution = true;

        return $factory;
    }

    public function forInstitution(Institution $institution): static
    {
        return $this->state(fn (array $attributes): array => [
            'institution_id' => $institution->getKey(),
        ]);
    }

    /**
     * Media & communication cell member: adds the auxiliary `media_cell` role
     * (on top of the student role unless another primary role state is applied).
     */
    public function mediaCell(): static
    {
        return $this->afterCreating(function (User $user): void {
            if ($user->primaryRole() === null) {
                $this->attachPrimaryRole($user, Role::Student, MemberType::Student, []);
            }

            $user->assignRole(self::roleModel(Role::MediaCell));
        });
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccountStatus::Pending,
            'status_reason' => null,
            'approved_at' => null,
            'approved_by' => null,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccountStatus::Suspended,
            'status_reason' => 'مخالفة متكررة لميثاق المجتمع.',
            'status_changed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AccountStatus::Rejected,
            'status_reason' => 'تعذّر التحقق من الانتماء إلى الجامعة.',
            'status_changed_at' => now(),
        ]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'email_verified_at' => null,
        ]);
    }

    public function onboarded(): static
    {
        return $this->state(fn (array $attributes): array => [
            'onboarded_at' => now(),
        ]);
    }

    public function notOnboarded(): static
    {
        return $this->state(fn (array $attributes): array => [
            'onboarded_at' => null,
        ]);
    }

    /**
     * Confirmed two-factor authentication (Fortify's encrypted secret and eight recovery codes).
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt(
                app(TwoFactorAuthenticationProvider::class)->generateSecretKey()
            ),
            'two_factor_recovery_codes' => Fortify::currentEncrypter()->encrypt(
                (string) json_encode(Collection::times(8, fn (): string => RecoveryCode::generate())->all())
            ),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Carries the institution-less flag over to the states derived from this factory.
     *
     * @param  array<string, mixed>  $arguments
     * @return static
     */
    protected function newInstance(array $arguments = [])
    {
        $factory = parent::newInstance($arguments);
        $factory->createsWithoutInstitution = $this->createsWithoutInstitution;

        return $factory;
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    protected function withPrimaryRole(Role $role, MemberType $memberType, array $profile): static
    {
        return $this->afterCreating(fn (User $user) => $this->attachPrimaryRole($user, $role, $memberType, $profile));
    }

    /**
     * Give the user exactly this primary role (keeping auxiliary roles) and a matching profile. The profile's
     * faculty belongs to the user's institution; institution-less users get no faculty or department.
     *
     * @param  array<string, mixed>  $profile
     */
    protected function attachPrimaryRole(User $user, Role $role, MemberType $memberType, array $profile): void
    {
        $this->assignOnlyPrimaryRole($user, $role);

        $user->profile()->delete();

        $institutionState = $user->institution_id === null
            ? ['faculty_id' => null, 'department_id' => null]
            : ['faculty_id' => Faculty::factory()->state(['institution_id' => $user->institution_id])];

        UserProfile::factory()
            ->forMemberType($memberType)
            ->for($user)
            ->state($institutionState)
            ->create($profile);

        $user->unsetRelation('profile');
    }

    protected function assignOnlyPrimaryRole(User $user, Role $role): void
    {
        foreach ($user->getRoleNames() as $roleName) {
            if ($roleName !== $role->value && Role::tryFrom($roleName)?->isPrimary()) {
                $user->removeRole($roleName);
            }
        }

        $user->assignRole(self::roleModel($role));
    }

    /**
     * The role record, created on the fly when the permission seeder has not run.
     */
    protected static function roleModel(Role $role): RoleModel
    {
        /** @var RoleModel $model */
        $model = RoleModel::findOrCreate($role->value, (string) config('auth.defaults.guard', 'web'));

        return $model;
    }
}

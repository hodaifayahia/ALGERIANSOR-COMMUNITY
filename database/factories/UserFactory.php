<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\User;
use App\Models\UserProfile;
use Database\Factories\Support\DemoData;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\RecoveryCode;
use Spatie\Permission\Models\Role as RoleModel;

/**
 * Default state: an active, verified, onboarded member without any role or profile.
 * Role states (admin/teacher/student/staff/mediaCell) also create a consistent profile.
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
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $person = DemoData::person(fake());
        $localPart = DemoData::emailLocalPart($person['first']['latin'], $person['family']['latin']);

        return [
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
     * Administrator (admin panel). Profile: staff member.
     *
     * @param  array<string, mixed>  $profile  Profile attribute overrides
     */
    public function admin(array $profile = []): static
    {
        return $this->withPrimaryRole(Role::Admin, MemberType::Staff, $profile);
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
     * @param  array<string, mixed>  $profile
     */
    protected function withPrimaryRole(Role $role, MemberType $memberType, array $profile): static
    {
        return $this->afterCreating(fn (User $user) => $this->attachPrimaryRole($user, $role, $memberType, $profile));
    }

    /**
     * Give the user exactly this primary role (keeping auxiliary roles) and a matching profile.
     *
     * @param  array<string, mixed>  $profile
     */
    protected function attachPrimaryRole(User $user, Role $role, MemberType $memberType, array $profile): void
    {
        foreach ($user->getRoleNames() as $roleName) {
            if ($roleName !== $role->value && Role::tryFrom($roleName)?->isPrimary()) {
                $user->removeRole($roleName);
            }
        }

        $user->assignRole(self::roleModel($role));

        $user->profile()->delete();

        UserProfile::factory()
            ->forMemberType($memberType)
            ->for($user)
            ->create($profile);

        $user->unsetRelation('profile');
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

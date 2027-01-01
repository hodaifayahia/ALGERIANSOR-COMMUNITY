<?php

namespace App\Actions\Fortify;

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\Institution;
use App\Models\User;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Settings\RegistrationSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use LogicException;

/**
 * Fortify registration (`POST /register`): validates the three-step wizard with RegistrationRules, then creates
 * the account, its academic profile and its interests in one transaction, in the institution the member chose
 * (ADR-043).
 *
 * - closed: when RegistrationSettings::registration_open (platform-wide kill switch) is off, or when no institution
 *   accepts registrations;
 * - primary role: MemberType::defaultRole() (staff members get the student role);
 * - e-mail: confirmed at once, so no verification message is sent and the account can be used immediately (ADR-136);
 * - status: students are active; teachers and staff are pending while their
 *   institution requires their approval (Institution::requiresApprovalFor()), and that institution's administrators
 *   are notified (national administrators when it has none);
 * - consent: privacy and terms timestamps plus `asr.privacy.consent_version` (Law 18-07 explicit consent);
 * - locale: the language the member registered in.
 */
class CreateNewUser implements CreatesNewUsers
{
    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        if (! static::registrationIsOpen()) {
            throw ValidationException::withMessages([
                'registration' => __('account.register.closed'),
            ]);
        }

        $rules = new RegistrationRules;
        $normalized = $rules->normalize($input);

        /** @var array{name_ar: string, name: string, email: string, password: string, institution_id: int, member_type: string, faculty_id: int|string, department_id: int|string, level?: string, student_id?: string, employee_id?: string|null, phone?: string|null, causes?: list<int>|null, skills?: list<string>|null} $data */
        $data = $rules->validator($normalized)->validate();

        $institution = $rules->institution($normalized)
            ?? throw new LogicException('A validated registration always names an institution that accepts registrations.');

        $memberType = MemberType::from($data['member_type']);
        $status = $institution->requiresApprovalFor($memberType) ? AccountStatus::Pending : AccountStatus::Active;

        $user = DB::transaction(function () use ($data, $institution, $memberType, $status): User {
            $user = new User([
                'institution_id' => $institution->getKey(),
                'name' => $data['name'],
                'name_ar' => $data['name_ar'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'status' => $status,
                'locale' => Locale::tryFrom(app()->getLocale()) ?? Locale::default(),
                'privacy_consent_at' => now(),
                'terms_accepted_at' => now(),
                'consent_version' => (string) config('asr.privacy.consent_version'),
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            $user->assignRole($memberType->defaultRole()->value);

            // The profile copies the user's institution on save (UserProfile::booted()).
            $user->profile()->create([
                'member_type' => $memberType,
                'level' => $data['level'] ?? null,
                'student_id' => $data['student_id'] ?? null,
                'employee_id' => $data['employee_id'] ?? null,
                'faculty_id' => (int) $data['faculty_id'],
                'department_id' => (int) $data['department_id'],
                'phone' => $data['phone'] ?? null,
                'skills' => ($data['skills'] ?? []) !== [] ? array_values($data['skills'] ?? []) : null,
            ]);

            $user->causes()->sync(array_map('intval', $data['causes'] ?? []));

            return $user;
        });

        if ($status === AccountStatus::Pending) {
            Notification::send(static::approversFor($institution), new NewTeacherAwaitingApproval($user));
        }

        return $user;
    }

    /**
     * Whether anyone can register: the platform-wide switch is on and at least one institution accepts registrations.
     */
    public static function registrationIsOpen(): bool
    {
        if (! (bool) RegistrationSettings::valueOrDefault('registration_open')) {
            return false;
        }

        return Institution::withoutGlobalScopes()->acceptingRegistrations()->exists();
    }

    /**
     * Who reviews a pending member of the institution: its active administrators who may approve accounts, else the
     * active national administrators (D3: the admin role holding `Access:AllInstitutions`). Unscoped on purpose:
     * the registration request is anonymous and national administrators belong to no institution.
     *
     * @return Collection<int, User>
     */
    public static function approversFor(Institution $institution): Collection
    {
        $institutionAdministrators = User::withoutInstitutionScope()
            ->role(Role::InstitutionAdmin->value)
            ->permission('Approve:User')
            ->where('institution_id', $institution->getKey())
            ->active()
            ->get();

        if ($institutionAdministrators->isNotEmpty()) {
            return $institutionAdministrators;
        }

        return User::withoutInstitutionScope()
            ->role(Role::Admin->value)
            ->permission('Access:AllInstitutions')
            ->active()
            ->get();
    }
}

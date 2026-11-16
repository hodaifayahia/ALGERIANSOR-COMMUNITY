<?php

namespace App\Actions\Fortify;

use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Models\User;
use App\Notifications\Auth\NewTeacherAwaitingApproval;
use App\Settings\RegistrationSettings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Fortify registration (`POST /register`): validates the three-step wizard with RegistrationRules, then creates
 * the account, its academic profile and its interests in one transaction.
 *
 * - primary role: MemberType::defaultRole() (staff members get the student role);
 * - status: students are active (they still verify their e-mail); teachers and staff are pending while
 *   RegistrationSettings requires their approval, and administrators are notified;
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
        $settings = app(RegistrationSettings::class);

        if (! $settings->registration_open) {
            throw ValidationException::withMessages([
                'registration' => __('account.register.closed'),
            ]);
        }

        $rules = new RegistrationRules($settings);

        /** @var array{name_ar: string, name: string, email: string, password: string, member_type: string, faculty_id: int|string, department_id: int|string, level?: string, student_id?: string, employee_id?: string|null, phone?: string|null, causes?: list<int>|null, skills?: list<string>|null} $data */
        $data = $rules->validator($rules->normalize($input))->validate();

        $memberType = MemberType::from($data['member_type']);
        $status = $this->initialStatus($memberType, $settings);

        $user = DB::transaction(function () use ($data, $memberType, $status): User {
            $user = User::create([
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

            $user->assignRole($memberType->defaultRole()->value);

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
            $this->notifyAdministrators($user);
        }

        return $user;
    }

    /**
     * Students are active at once (e-mail verification still applies); teachers and staff follow the
     * approval switches of RegistrationSettings.
     */
    protected function initialStatus(MemberType $memberType, RegistrationSettings $settings): AccountStatus
    {
        $requiresApproval = match ($memberType) {
            MemberType::Student => false,
            MemberType::Teacher => $settings->teachers_require_approval,
            MemberType::Staff => $settings->staff_require_approval,
        };

        return $requiresApproval ? AccountStatus::Pending : AccountStatus::Active;
    }

    protected function notifyAdministrators(User $member): void
    {
        $administrators = User::query()->role(Role::Admin->value)->active()->get();

        if ($administrators->isNotEmpty()) {
            Notification::send($administrators, new NewTeacherAwaitingApproval($member));
        }
    }
}

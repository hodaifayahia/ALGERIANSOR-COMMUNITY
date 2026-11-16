<?php

namespace App\Actions\Fortify;

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use App\Rules\AlgerianPhoneNumber;
use App\Rules\AllowedEmailDomain;
use App\Rules\ProfileFields;
use App\Settings\RegistrationSettings;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validation of the registration wizard (used by CreateNewUser): rules, messages and attribute names of the
 * three steps (account, academic profile, interests and consent) in one place.
 *
 * Students must give their level and student number; teachers and staff may give a staff number.
 * The department must belong to the chosen faculty, the e-mail domain must be whitelisted while
 * RegistrationSettings restricts domains, and both consents must be given.
 */
class RegistrationRules
{
    use PasswordValidationRules;

    public function __construct(private readonly RegistrationSettings $settings) {}

    /**
     * Trim and normalise the raw input before validation: squished names, lowercased e-mail, national-format
     * phone number, identifiers without spaces (Arabic-Indic digits converted), integer ids and clean skills.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function normalize(array $input): array
    {
        foreach (['name_ar', 'name'] as $key) {
            if (is_string($input[$key] ?? null)) {
                $input[$key] = Str::squish($input[$key]);
            }
        }

        if (is_string($input['email'] ?? null)) {
            $input['email'] = ProfileFields::normalizeEmail($input['email']);
        }

        foreach (['student_id', 'employee_id', 'phone'] as $key) {
            if (is_string($input[$key] ?? null) && trim($input[$key]) === '') {
                $input[$key] = null;
            }
        }

        foreach (['student_id', 'employee_id'] as $key) {
            if (is_string($input[$key] ?? null)) {
                $input[$key] = ProfileFields::normalizeIdentifier($input[$key]);
            }
        }

        if (is_string($input['phone'] ?? null)) {
            $input['phone'] = AlgerianPhoneNumber::normalize($input['phone']);
        }

        if (is_array($input['causes'] ?? null)) {
            $input['causes'] = array_values(array_map(
                static fn (mixed $cause): mixed => is_numeric($cause) ? (int) $cause : $cause,
                $input['causes'],
            ));
        }

        if (is_array($input['skills'] ?? null)) {
            $input['skills'] = array_values(array_filter(
                array_map(static fn (mixed $skill): mixed => is_string($skill) ? Str::squish($skill) : $skill, $input['skills']),
                static fn (mixed $skill): bool => $skill !== '' && $skill !== null,
            ));
        }

        return $input;
    }

    /**
     * @param  array<string, mixed>  $input  Normalised input
     * @return array<string, mixed>
     */
    public function rules(array $input): array
    {
        $memberType = is_string($input['member_type'] ?? null) ? MemberType::tryFrom($input['member_type']) : null;
        $isStudent = $memberType === MemberType::Student;
        $facultyId = filter_var($input['faculty_id'] ?? null, FILTER_VALIDATE_INT);

        return [
            'name_ar' => ['required', 'string', 'min:3', 'max:'.ProfileFields::NAME_MAX_LENGTH, 'regex:'.ProfileFields::NAME_AR_PATTERN],
            'name' => ['required', 'string', 'min:3', 'max:'.ProfileFields::NAME_MAX_LENGTH, 'regex:'.ProfileFields::NAME_LATIN_PATTERN],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique(User::class, 'email'),
                new AllowedEmailDomain($this->settings),
            ],
            'password' => $this->passwordRules(),
            'member_type' => ['required', 'string', Rule::enum(MemberType::class)],
            'faculty_id' => ['required', 'integer', Rule::exists(Faculty::class, 'id')->where('is_active', true)],
            'department_id' => [
                'required',
                'integer',
                Rule::exists(Department::class, 'id')
                    ->where('is_active', true)
                    ->where('faculty_id', $facultyId === false ? 0 : $facultyId),
            ],
            'level' => $isStudent
                ? ['required', 'string', Rule::enum(AcademicLevel::class)]
                : ['exclude'],
            'student_id' => $isStudent
                ? ['required', 'string', 'max:'.ProfileFields::IDENTIFIER_MAX_LENGTH, 'regex:'.ProfileFields::IDENTIFIER_PATTERN, Rule::unique(UserProfile::class, 'student_id')]
                : ['exclude'],
            'employee_id' => $isStudent
                ? ['exclude']
                : ['nullable', 'string', 'max:'.ProfileFields::IDENTIFIER_MAX_LENGTH, 'regex:'.ProfileFields::IDENTIFIER_PATTERN, Rule::unique(UserProfile::class, 'employee_id')],
            'phone' => ['nullable', 'string', 'max:20', new AlgerianPhoneNumber],
            'causes' => ['nullable', 'array', 'max:'.$this->maxCauses()],
            'causes.*' => ['integer', 'distinct', Rule::exists(Cause::class, 'id')->where('is_active', true)],
            'skills' => ['nullable', 'array', 'max:'.$this->maxSkills()],
            'skills.*' => ['string', 'min:2', 'max:'.ProfileFields::SKILL_MAX_LENGTH, 'distinct:ignore_case'],
            'privacy_consent' => ['accepted'],
            'terms' => ['accepted'],
        ];
    }

    /**
     * Messages for the rules whose generic message would not tell the member what to do.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name_ar.regex' => __('account.register.validation.name_ar_script'),
            'name.regex' => __('account.register.validation.name_latin_script'),
            'email.unique' => __('account.register.validation.email_taken'),
            'department_id.exists' => __('account.register.validation.department_mismatch'),
            'level.required' => __('account.register.validation.level_required'),
            'student_id.required' => __('account.register.validation.student_id_required'),
            'student_id.regex' => __('account.register.validation.student_id_format'),
            'student_id.unique' => __('account.register.validation.student_id_taken'),
            'employee_id.regex' => __('account.register.validation.employee_id_format'),
            'employee_id.unique' => __('account.register.validation.employee_id_taken'),
            'causes.max' => __('account.register.validation.causes_max'),
            'skills.max' => __('account.register.validation.skills_max'),
            'privacy_consent.accepted' => __('account.register.validation.privacy_consent_required'),
            'terms.accepted' => __('account.register.validation.terms_required'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach ([
            'name_ar', 'name', 'email', 'password', 'password_confirmation', 'member_type', 'faculty_id',
            'department_id', 'level', 'student_id', 'employee_id', 'phone', 'causes', 'skills',
            'privacy_consent', 'terms',
        ] as $field) {
            $attributes[$field] = __("account.register.fields.{$field}");
        }

        $attributes['causes.*'] = __('account.register.fields.cause');
        $attributes['skills.*'] = __('account.register.fields.skill');

        return $attributes;
    }

    /**
     * @param  array<string, mixed>  $input  Normalised input
     */
    public function validator(array $input): ValidatorContract
    {
        return Validator::make($input, $this->rules($input), $this->messages(), $this->attributes());
    }

    public function maxCauses(): int
    {
        return (int) config('asr.registration.max_causes', 8);
    }

    public function maxSkills(): int
    {
        return (int) config('asr.registration.max_skills', 10);
    }
}

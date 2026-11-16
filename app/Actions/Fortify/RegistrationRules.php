<?php

namespace App\Actions\Fortify;

use App\Enums\AcademicLevel;
use App\Enums\MemberType;
use App\Models\Institution;
use App\Models\User;
use App\Rules\AlgerianPhoneNumber;
use App\Rules\AllowedEmailDomain;
use App\Rules\ProfileFields;
use App\Support\Institutions\ScopedRules;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validation of the registration wizard (used by CreateNewUser): rules, messages and attribute names of the
 * three steps (account, academic profile, interests and consent) in one place.
 *
 * Registration happens in one institution (ADR-043): the chosen institution must be active and accept
 * registrations; the faculty and department must be active ones of that institution (the department of the chosen
 * faculty); causes are shared ones or local causes of that institution; student and staff numbers are unique inside
 * the institution; the e-mail domain must be one of the institution's while it restricts domains. `exists`/`unique`
 * are database rules that the Eloquent institution scope never touches, hence App\Support\Institutions\ScopedRules.
 *
 * Students must give their level and student number; teachers and staff may give a staff number. Both consents
 * must be given.
 */
class RegistrationRules
{
    use PasswordValidationRules;

    /**
     * Institutions resolved by id during this validation (null when the id does not accept registrations).
     *
     * @var array<int, Institution|null>
     */
    private array $resolvedInstitutions = [];

    /**
     * Active institutions accepting registrations, in display order. Unscoped on purpose: the registration form
     * offers every open institution whoever looks at it.
     *
     * @return Collection<int, Institution>
     */
    public static function openInstitutions(): Collection
    {
        return Institution::withoutGlobalScopes()->acceptingRegistrations()->ordered()->get();
    }

    /**
     * Trim and normalise the raw input before validation: squished names, lowercased e-mail, national-format
     * phone number, identifiers without spaces (Arabic-Indic digits converted), integer ids and clean skills.
     *
     * The form hides the institution select and presets its value when exactly one institution accepts
     * registrations; a request that leaves it out then gets that institution, the only possible choice.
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

        $input['institution_id'] = $this->normalizeInstitutionId($input['institution_id'] ?? null);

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
     * The institution the input registers in, when it exists, is active and accepts registrations.
     *
     * @param  array<string, mixed>  $input  Normalised input
     */
    public function institution(array $input): ?Institution
    {
        $institutionId = filter_var($input['institution_id'] ?? null, FILTER_VALIDATE_INT);

        if ($institutionId === false || $institutionId <= 0) {
            return null;
        }

        if (! array_key_exists($institutionId, $this->resolvedInstitutions)) {
            $this->resolvedInstitutions[$institutionId] = Institution::withoutGlobalScopes()
                ->acceptingRegistrations()
                ->whereKey($institutionId)
                ->first();
        }

        return $this->resolvedInstitutions[$institutionId];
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
        $institution = $this->institution($input);

        // An unknown or closed institution matches no row: every scoped rule below then fails safely.
        $institutionId = $institution === null ? 0 : (int) $institution->getKey();

        return [
            'name_ar' => ['required', 'string', 'min:3', 'max:'.ProfileFields::NAME_MAX_LENGTH, 'regex:'.ProfileFields::NAME_AR_PATTERN],
            'name' => ['required', 'string', 'min:3', 'max:'.ProfileFields::NAME_MAX_LENGTH, 'regex:'.ProfileFields::NAME_LATIN_PATTERN],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique(User::class, 'email'),
                ...($institution === null ? [] : [new AllowedEmailDomain($institution)]),
            ],
            'password' => $this->passwordRules(),
            'institution_id' => [
                'required',
                'integer',
                Rule::exists('institutions', 'id')->where('is_active', true)->where('registration_open', true),
            ],
            'member_type' => ['required', 'string', Rule::in(array_map(static fn (MemberType $type): string => $type->value, MemberType::registrable()))],
            'faculty_id' => ['required', 'integer', ScopedRules::exists('faculties', $institutionId)->where('is_active', true)],
            'department_id' => [
                'required',
                'integer',
                ScopedRules::exists('departments', $institutionId)
                    ->where('is_active', true)
                    ->where('faculty_id', $facultyId === false ? 0 : $facultyId),
            ],
            'level' => $isStudent
                ? ['required', 'string', Rule::enum(AcademicLevel::class)]
                : ['exclude'],
            'student_id' => $isStudent
                ? ['required', 'string', 'max:'.ProfileFields::IDENTIFIER_MAX_LENGTH, 'regex:'.ProfileFields::IDENTIFIER_PATTERN, ScopedRules::unique('user_profiles', $institutionId, 'student_id')]
                : ['exclude'],
            'employee_id' => $isStudent
                ? ['exclude']
                : ['nullable', 'string', 'max:'.ProfileFields::IDENTIFIER_MAX_LENGTH, 'regex:'.ProfileFields::IDENTIFIER_PATTERN, ScopedRules::unique('user_profiles', $institutionId, 'employee_id')],
            'phone' => ['nullable', 'string', 'max:20', new AlgerianPhoneNumber],
            'causes' => ['nullable', 'array', 'max:'.$this->maxCauses()],
            'causes.*' => ['integer', 'distinct', ScopedRules::existsSharedOr('causes', $institutionId)->where('is_active', true)],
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
            'institution_id.required' => __('account.register.validation.institution_required'),
            'institution_id.integer' => __('account.register.validation.institution_unavailable'),
            'institution_id.exists' => __('account.register.validation.institution_unavailable'),
            'faculty_id.exists' => __('account.register.validation.faculty_unavailable'),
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
            'name_ar', 'name', 'email', 'password', 'password_confirmation', 'institution_id', 'member_type',
            'faculty_id', 'department_id', 'level', 'student_id', 'employee_id', 'phone', 'causes', 'skills',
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

    /**
     * An integer id when one was given, the only open institution when none was given, else the raw value (the
     * `integer` rule then reports it).
     */
    private function normalizeInstitutionId(mixed $value): mixed
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value) && trim($value) !== '') {
            return ctype_digit(trim($value)) ? (int) trim($value) : $value;
        }

        if ($value !== null && $value !== '') {
            return $value;
        }

        $open = Institution::withoutGlobalScopes()->acceptingRegistrations()->limit(2)->pluck('id');

        return $open->count() === 1 ? (int) $open->first() : null;
    }
}

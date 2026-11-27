<?php

namespace App\Filament\Shared\Pages\Auth;

use App\Enums\AcademicLevel;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use App\Filament\Shared\Pages\Auth\Concerns\InteractsWithProfileForm;
use App\Http\Middleware\SetLocale;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Institution;
use App\Models\User;
use App\Models\UserProfile;
use App\Rules\AlgerianPhoneNumber;
use App\Rules\ProfileFields;
use App\Support\Api\ApiTokenIssuer;
use App\Support\Brand\IllustratedAvatars;
use App\Support\Institutions\ScopedRules;
use Closure;
use Filament\Auth\Pages\EditProfile as BaseEditProfile;
use Filament\Facades\Filament;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;
use LogicException;
use SensitiveParameter;

/**
 * Profile page of every panel (registered with `->profile(EditProfile::class, isSimple: false)`).
 *
 * Sections: identity (photo, illustrated avatar, names, e-mail, phone), academic details (institution and member type are read-only;
 * the department must belong to the faculty), interests and skills, preferences (language, profile visibility) and
 * password. Fields use the rules shared with registration and the admin user form (ProfileFields,
 * AlgerianPhoneNumber), so data entered there can be saved here again unchanged.
 *
 * Institutions (ADR-041, ADR-043): faculty and department options are those of the member's own institution,
 * student and staff numbers are unique inside it, and a new e-mail address must satisfy its domain restriction.
 * Members without an institution (national administrators, partners) only see their identity (photo, names, e-mail),
 * language and password: no academic profile is shown, created or changed for them.
 *
 * Alumni (ADR-045) keep their level, student number, faculty and department as history: the page shows them
 * read-only and never changes them on save.
 *
 * Changing the e-mail address or the password needs the current password. A new e-mail address is not
 * saved directly: Filament's e-mail change verification sends a signed link to the new address (and a
 * notice with a block link to the current one), and the address changes, verified, once the link is opened.
 * Changing the language also switches the session and reloads the page in the new language and direction.
 * The whole save runs in one database transaction.
 */
class EditProfile extends BaseEditProfile
{
    use InteractsWithProfileForm;

    /**
     * Algerian mobile numbers (05, 06, 07 + 8 digits), checked after normalisation: the pattern of the
     * rule shared with the registration form and the admin user form.
     */
    public const string PHONE_PATTERN = AlgerianPhoneNumber::PATTERN;

    protected Width|string|null $maxContentWidth = Width::FiveExtraLarge;

    /**
     * The account, its profile, its causes and its photo are saved together or not at all.
     */
    protected ?bool $hasDatabaseTransactions = true;

    /**
     * Set while saving: the page reloads in this language.
     */
    protected ?Locale $switchedLocale = null;

    /**
     * @var array<int, string>|null
     */
    protected ?array $facultyOptions = null;

    public static function getLabel(): string
    {
        return __('navigation.pages.profile');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('profile.subheading');
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema
            ->model($this->getUser())
            ->operation('edit')
            ->statePath('data');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getIdentitySection(),
                $this->getAcademicSection(),
                $this->getInterestsSection(),
                $this->getPreferencesSection(),
                $this->getPasswordSection(),
            ]);
    }

    /**
     * Normalise an Algerian phone number like the registration form does: drop spaces, dots, dashes and
     * parentheses, convert Arabic-Indic digits, turn +213 / 00213 into a leading 0.
     */
    protected static function normalizePhone(mixed $phone): ?string
    {
        return AlgerianPhoneNumber::normalizeOrNull($phone);
    }

    protected function getIdentitySection(): Section
    {
        return Section::make(__('profile.sections.identity.heading'))
            ->description(__('profile.sections.identity.description'))
            ->icon(Heroicon::OutlinedUserCircle)
            ->columns(2)
            ->schema([
                $this->getAvatarFormComponent()
                    ->columnSpanFull(),
                $this->getAvatarPresetFormComponent()
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('name_ar')
                    ->label(__('models.attributes.name_ar'))
                    ->required()
                    ->maxLength(ProfileFields::NAME_MAX_LENGTH)
                    ->regex(ProfileFields::NAME_AR_PATTERN)
                    ->validationMessages(['regex' => __('profile.validation.name_ar_script')])
                    ->autocomplete('name')
                    ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                TextInput::make('name')
                    ->label(__('models.attributes.name'))
                    ->required()
                    ->maxLength(ProfileFields::NAME_MAX_LENGTH)
                    ->regex(ProfileFields::NAME_LATIN_PATTERN)
                    ->validationMessages(['regex' => __('profile.validation.name_latin_script')])
                    ->autocomplete('name')
                    ->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('email')
                    ->label(__('models.attributes.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->mutateStateForValidationUsing(fn (mixed $state): mixed => ProfileFields::normalizeEmail($state))
                    ->dehydrateStateUsing(fn (mixed $state): mixed => ProfileFields::normalizeEmail($state))
                    ->unique(table: User::class, ignoreRecord: true)
                    ->rule(fn (): Closure => $this->allowedEmailDomainRule())
                    ->helperText(__('profile.fields.email.helper'))
                    ->live(onBlur: true)
                    ->autocomplete('email')
                    ->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('phone')
                    ->label(__('models.attributes.phone'))
                    ->tel()
                    ->telRegex(self::PHONE_PATTERN)
                    ->maxLength(20)
                    ->mutateStateForValidationUsing(fn (mixed $state): ?string => static::normalizePhone($state))
                    ->dehydrateStateUsing(fn (mixed $state): ?string => static::normalizePhone($state))
                    ->validationMessages(['regex' => __('profile.validation.phone')])
                    ->placeholder(__('profile.fields.phone.placeholder'))
                    ->helperText(__('profile.fields.phone.helper'))
                    ->autocomplete('tel')
                    ->extraInputAttributes(['dir' => 'ltr'])
                    ->visible(fn (): bool => $this->hasInstitution()),
            ]);
    }

    protected function getAcademicSection(): Section
    {
        return Section::make(__('profile.sections.academic.heading'))
            ->description(__('profile.sections.academic.description'))
            ->icon(Heroicon::OutlinedAcademicCap)
            ->columns(2)
            ->visible(fn (): bool => $this->hasInstitution())
            ->schema([
                TextEntry::make('institution_label')
                    ->label(__('models.attributes.institution'))
                    ->state(fn (): ?string => $this->getInstitution()?->name)
                    ->belowContent(__('profile.fields.institution.helper')),
                TextEntry::make('member_type_label')
                    ->label(__('models.attributes.member_type'))
                    ->state(fn (): string => $this->getMemberType()->getLabel())
                    ->badge()
                    ->color('primary')
                    ->belowContent(__('profile.fields.member_type.helper')),
                TextEntry::make('alumni_history')
                    ->hiddenLabel()
                    ->state(fn (): string => __('profile.fields.alumni_history.text', [
                        'year' => (string) ($this->getMember()->profile->graduation_year ?? ''),
                    ]))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('gray')
                    ->visible(fn (): bool => $this->isAlumni())
                    ->columnSpanFull(),
                Select::make('faculty_id')
                    ->label(__('models.attributes.faculty'))
                    ->options(fn (): array => $this->getFacultyOptions())
                    ->searchable()
                    ->required(fn (): bool => $this->requiresAcademicPlacement())
                    ->disabled(fn (): bool => $this->isAlumni())
                    ->live()
                    ->afterStateUpdated(fn (Set $set): mixed => $set('department_id', null)),
                Select::make('department_id')
                    ->label(__('models.attributes.department'))
                    ->options(fn (Get $get): array => $this->getDepartmentOptions($get('faculty_id')))
                    ->searchable()
                    ->required(fn (): bool => $this->requiresAcademicPlacement())
                    ->disabled(fn (Get $get): bool => $this->isAlumni() || blank($get('faculty_id')))
                    ->placeholder(fn (Get $get): ?string => blank($get('faculty_id')) ? __('profile.fields.department.choose_faculty_first') : null)
                    ->rule(fn (Get $get) => ScopedRules::exists('departments', $this->getInstitutionId())->where('faculty_id', $get('faculty_id')))
                    ->validationMessages([
                        'exists' => __('profile.validation.department_faculty'),
                        'in' => __('profile.validation.department_faculty'),
                    ]),
                Select::make('level')
                    ->label(__('models.attributes.level'))
                    ->options(AcademicLevel::class)
                    ->required(fn (): bool => $this->getMemberType() === MemberType::Student)
                    ->disabled(fn (): bool => $this->isAlumni())
                    ->visible(fn (): bool => $this->hasStudentRecord()),
                TextInput::make('student_id')
                    ->label(__('models.attributes.student_id'))
                    ->required(fn (): bool => $this->getMemberType() === MemberType::Student)
                    ->disabled(fn (): bool => $this->isAlumni())
                    ->maxLength(ProfileFields::IDENTIFIER_MAX_LENGTH)
                    ->mutateStateForValidationUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->dehydrateStateUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->regex(ProfileFields::IDENTIFIER_PATTERN)
                    ->validationMessages(['regex' => __('profile.validation.identifier')])
                    ->unique(
                        table: UserProfile::class,
                        ignorable: fn (): ?UserProfile => $this->getMember()->profile,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('institution_id', $this->getInstitutionId()),
                    )
                    ->visible(fn (): bool => $this->hasStudentRecord())
                    ->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('employee_id')
                    ->label(__('models.attributes.employee_id'))
                    ->maxLength(ProfileFields::IDENTIFIER_MAX_LENGTH)
                    ->mutateStateForValidationUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->dehydrateStateUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->regex(ProfileFields::IDENTIFIER_PATTERN)
                    ->validationMessages(['regex' => __('profile.validation.identifier')])
                    ->unique(
                        table: UserProfile::class,
                        ignorable: fn (): ?UserProfile => $this->getMember()->profile,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('institution_id', $this->getInstitutionId()),
                    )
                    ->helperText(__('profile.fields.employee_id.helper'))
                    ->visible(fn (): bool => ! $this->hasStudentRecord())
                    ->extraInputAttributes(['dir' => 'ltr']),
            ]);
    }

    protected function getInterestsSection(): Section
    {
        $maxSkills = (int) config('asr.registration.max_skills');

        return Section::make(__('profile.sections.interests.heading'))
            ->description(__('profile.sections.interests.description'))
            ->icon(Heroicon::OutlinedHeart)
            ->visible(fn (): bool => $this->hasInstitution())
            ->schema([
                $this->getCausesFormComponent()
                    ->helperText(__('profile.fields.causes.helper', ['max' => (int) config('asr.registration.max_causes')])),
                Textarea::make('bio')
                    ->label(__('models.attributes.bio'))
                    ->rows(4)
                    ->maxLength(ProfileFields::BIO_MAX_LENGTH)
                    ->helperText(__('profile.fields.bio.helper', ['max' => ProfileFields::BIO_MAX_LENGTH])),
                TagsInput::make('skills')
                    ->label(__('models.attributes.skills'))
                    ->placeholder(__('profile.fields.skills.placeholder'))
                    ->helperText(__('profile.fields.skills.helper', ['max' => $maxSkills]))
                    ->suggestions(fn (): array => array_values(array_filter((array) __('profile.skill_suggestions'), is_string(...))))
                    ->splitKeys(['Tab', ',', '،'])
                    ->rules(['array', "max:{$maxSkills}"])
                    ->nestedRecursiveRules(['string', 'max:'.ProfileFields::SKILL_MAX_LENGTH, 'distinct'])
                    ->validationMessages(['max' => __('profile.validation.skills_max', ['max' => $maxSkills])]),
            ]);
    }

    protected function getPreferencesSection(): Section
    {
        return Section::make(__('profile.sections.preferences.heading'))
            ->description(fn (): string => $this->hasInstitution()
                ? __('profile.sections.preferences.description')
                : __('profile.sections.preferences.description_language_only'))
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->schema([
                ToggleButtons::make('locale')
                    ->label(__('models.attributes.locale'))
                    ->options(collect(Locale::cases())
                        ->mapWithKeys(fn (Locale $locale): array => [$locale->value => $locale->nativeName()])
                        ->all())
                    ->inline()
                    ->required()
                    ->helperText(__('profile.fields.locale.helper')),
                Radio::make('visibility')
                    ->label(__('models.attributes.visibility'))
                    ->options(ProfileVisibility::class)
                    ->required()
                    ->helperText(__('profile.fields.visibility.helper'))
                    ->visible(fn (): bool => $this->hasInstitution()),
            ]);
    }

    protected function getPasswordSection(): Section
    {
        return Section::make(__('profile.sections.password.heading'))
            ->description(__('profile.sections.password.description'))
            ->icon(Heroicon::OutlinedKey)
            ->columns(2)
            ->schema([
                TextInput::make('password')
                    ->label(__('profile.fields.password.label'))
                    ->validationAttribute(__('profile.fields.password.label'))
                    ->helperText(__('profile.fields.password.helper'))
                    ->password()
                    ->revealable(filament()->arePasswordsRevealable())
                    ->rule(Password::defaults())
                    ->showAllValidationMessages()
                    ->autocomplete('new-password')
                    ->dehydrated(fn (#[SensitiveParameter] mixed $state): bool => filled($state))
                    ->dehydrateStateUsing(fn (#[SensitiveParameter] mixed $state): string => Hash::make((string) $state))
                    ->live(debounce: 500)
                    ->same('passwordConfirmation'),
                TextInput::make('passwordConfirmation')
                    ->label(__('profile.fields.password_confirmation.label'))
                    ->validationAttribute(__('profile.fields.password_confirmation.label'))
                    ->password()
                    ->revealable(filament()->arePasswordsRevealable())
                    ->required()
                    ->autocomplete('new-password')
                    ->visible(fn (Get $get): bool => filled($get('password')))
                    ->dehydrated(false),
                TextInput::make('currentPassword')
                    ->label(__('profile.fields.current_password.label'))
                    ->validationAttribute(__('profile.fields.current_password.label'))
                    ->belowContent(__('profile.fields.current_password.helper'))
                    ->password()
                    ->revealable(filament()->arePasswordsRevealable())
                    ->required()
                    ->currentPassword(guard: Filament::getAuthGuard())
                    ->autocomplete('current-password')
                    ->visible(fn (Get $get): bool => filled($get('password')) || $this->isNewEmail($get('email')))
                    ->dehydrated(false)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Only the fields of this form go to the browser (no other account attributes).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $member = $this->getMember();
        $profile = $this->hasInstitution() ? $member->profile : null;

        return [
            'avatar_preset' => IllustratedAvatars::presetFor($member),
            'name_ar' => $member->name_ar,
            'name' => $member->name,
            'email' => $member->email,
            'phone' => $profile?->phone,
            'faculty_id' => $profile?->faculty_id,
            'department_id' => $profile?->department_id,
            'level' => $profile?->level?->value,
            'student_id' => $profile?->student_id,
            'employee_id' => $profile?->employee_id,
            'causes' => $this->hasInstitution() ? $this->getCauseState($member) : [],
            'bio' => $profile?->bio,
            'skills' => $profile->skills ?? [],
            'locale' => $member->locale->value,
            'visibility' => ($profile->visibility ?? ProfileVisibility::Platform)->value,
        ];
    }

    /**
     * The e-mail address is never written here: a new address goes through Filament's e-mail change
     * verification (sendEmailChangeVerification()), sent last so that a failed save sends nothing, and the
     * account keeps its current, verified address until the new one is confirmed.
     *
     * Members without an institution have no academic profile: only their account is saved.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, #[SensitiveParameter] array $data): Model
    {
        if (! $record instanceof User) {
            throw new LogicException('The profile page edits ASR members only.');
        }

        $previousLocale = $record->locale;

        $record->fill(Arr::only($data, ['name_ar', 'name', 'avatar_preset', 'locale', 'password']));
        $passwordChanged = $record->isDirty('password');
        $record->save();

        if ($passwordChanged) {
            // A new password signs every mobile device out too (ADR P9-G).
            app(ApiTokenIssuer::class)->revokeAll($record);
        }

        if ($this->hasInstitution()) {
            $this->saveProfile($record, $data);
            $this->syncCauses($record, (array) ($data['causes'] ?? []));
        }

        $this->form->model($record)->saveRelationships();

        if ($record->locale !== $previousLocale) {
            $this->switchedLocale = $record->locale;
        }

        $newEmail = $data['email'] ?? null;

        if (is_string($newEmail) && $this->isNewEmail($newEmail)) {
            $this->sendEmailChangeVerification($record, $newEmail);
        }

        if ($this->switchedLocale !== null) {
            session()->put(SetLocale::SESSION_KEY, $this->switchedLocale->value);
        }

        return $record;
    }

    /**
     * Alumni keep their level, student number, faculty and department as history (whatever the submitted state);
     * teachers and staff have no level or student number.
     *
     * @param  array<string, mixed>  $data
     */
    protected function saveProfile(User $member, array $data): void
    {
        $profile = $member->profile ?? $member->profile()->make([
            'member_type' => $this->getMemberType(),
        ]);

        $bio = trim((string) ($data['bio'] ?? ''));
        $skills = array_values(array_unique(array_filter(
            array_map(static fn (mixed $skill): string => trim((string) $skill), (array) ($data['skills'] ?? [])),
            static fn (string $skill): bool => $skill !== '',
        )));

        $profile->fill([
            'phone' => $data['phone'] ?? null,
            'bio' => $bio !== '' ? $bio : null,
            'skills' => $skills !== [] ? $skills : null,
            'visibility' => $data['visibility'] ?? ProfileVisibility::Platform,
        ]);

        if ($profile->member_type !== MemberType::Alumni) {
            $isStudent = $profile->member_type === MemberType::Student;

            $profile->fill([
                'faculty_id' => $data['faculty_id'] ?? null,
                'department_id' => filled($data['faculty_id'] ?? null) ? ($data['department_id'] ?? null) : null,
                'level' => $isStudent ? ($data['level'] ?? null) : null,
                'student_id' => $isStudent ? ($data['student_id'] ?? null) : null,
                'employee_id' => $isStudent ? null : (filled($data['employee_id'] ?? null) ? $data['employee_id'] : null),
            ]);
        }

        $profile->save();

        $member->setRelation('profile', $profile);
    }

    protected function afterSave(): void
    {
        $this->data['currentPassword'] = null;
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('profile.notifications.saved', locale: $this->switchedLocale?->value);
    }

    /**
     * Filament's confirmation, in the language the page reloads in when the language changed too.
     */
    protected function getEmailChangeVerificationSentNotification(string $newEmail): ?Notification
    {
        $locale = $this->switchedLocale?->value;

        return Notification::make()
            ->success()
            ->title(__('filament-panels::auth/pages/edit-profile.notifications.email_change_verification_sent.title', ['email' => $newEmail], $locale))
            ->body(__('filament-panels::auth/pages/edit-profile.notifications.email_change_verification_sent.body', ['email' => $newEmail], $locale));
    }

    protected function getRedirectUrl(): ?string
    {
        return $this->switchedLocale !== null ? static::getUrl() : null;
    }

    /**
     * Whether the typed address differs from the member's current one once both are normalised
     * (the same address typed with capitals or spaces is not a change).
     */
    protected function isNewEmail(mixed $email): bool
    {
        return ProfileFields::normalizeEmail($email) !== ProfileFields::normalizeEmail($this->getMember()->email);
    }

    /**
     * A new e-mail address must belong to one of the member's institution domains while that institution restricts
     * registrations to them (Institution::allowsEmail()). The current address is always accepted; members without
     * an institution have no domain rule.
     */
    protected function allowedEmailDomainRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value) || mb_strtolower($value) === mb_strtolower($this->getMember()->email)) {
                return;
            }

            $institution = $this->getInstitution();

            if ($institution !== null && ! $institution->allowsEmail($value)) {
                $fail(__('profile.validation.email_domain', ['institution' => (string) $institution->name]));
            }
        };
    }

    /**
     * The member type is fixed at registration; members without a profile get the one of their role.
     */
    protected function getMemberType(): MemberType
    {
        $member = $this->getMember();

        return $member->profile->member_type ?? match ($member->primaryRole()) {
            Role::Teacher => MemberType::Teacher,
            Role::Student => MemberType::Student,
            default => MemberType::Staff,
        };
    }

    protected function isAlumni(): bool
    {
        return $this->getMemberType() === MemberType::Alumni;
    }

    /**
     * Students and alumni (whose student record is kept as history) have a level and a student number.
     */
    protected function hasStudentRecord(): bool
    {
        return in_array($this->getMemberType(), [MemberType::Student, MemberType::Alumni], true);
    }

    /**
     * Students and teachers belong to a faculty and a department; staff members may not, and the placement of
     * alumni is read-only history.
     */
    protected function requiresAcademicPlacement(): bool
    {
        return in_array($this->getMemberType(), [MemberType::Student, MemberType::Teacher], true);
    }

    /**
     * Whether the member belongs to an institution (national administrators and partners do not).
     */
    protected function hasInstitution(): bool
    {
        return $this->getMember()->institution_id !== null;
    }

    /**
     * The member's institution id; 0 (matches no row) for members without one.
     */
    protected function getInstitutionId(): int
    {
        return (int) $this->getMember()->institution_id;
    }

    protected function getInstitution(): ?Institution
    {
        return $this->hasInstitution() ? $this->getMember()->loadMissing('institution')->institution : null;
    }

    /**
     * Active faculties of the member's institution, plus the member's current one even if it was deactivated.
     * Filtered explicitly (unscoped query) so the options never depend on the institution view.
     *
     * @return array<int, string>
     */
    protected function getFacultyOptions(): array
    {
        $currentFacultyId = $this->getMember()->profile?->faculty_id;

        return $this->facultyOptions ??= Faculty::withoutInstitutionScope()
            ->where('institution_id', $this->getInstitutionId())
            ->where(function (Builder $query) use ($currentFacultyId): void {
                $query->where('is_active', true);

                if ($currentFacultyId !== null) {
                    $query->orWhere('id', $currentFacultyId);
                }
            })
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Faculty $faculty): array => [$faculty->getKey() => (string) $faculty->name])
            ->all();
    }

    /**
     * Active departments of the chosen faculty (of the member's institution), plus the member's current one even if
     * it was deactivated.
     *
     * @return array<int, string>
     */
    protected function getDepartmentOptions(mixed $facultyId): array
    {
        if (blank($facultyId)) {
            return [];
        }

        $currentDepartmentId = $this->getMember()->profile?->department_id;

        return Department::withoutInstitutionScope()
            ->where('institution_id', $this->getInstitutionId())
            ->where('faculty_id', $facultyId)
            ->where(function (Builder $query) use ($currentDepartmentId): void {
                $query->where('is_active', true);

                if ($currentDepartmentId !== null) {
                    $query->orWhere('id', $currentDepartmentId);
                }
            })
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Department $department): array => [$department->getKey() => (string) $department->name])
            ->all();
    }

    protected function getMember(): User
    {
        $user = $this->getUser();

        if (! $user instanceof User) {
            throw new LogicException('The profile page edits ASR members only.');
        }

        return $user;
    }
}

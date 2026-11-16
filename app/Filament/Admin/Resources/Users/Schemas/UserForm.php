<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Users\Support\AccountAccess;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\Scopes\InstitutionScope;
use App\Models\User;
use App\Models\UserProfile;
use App\Rules\AlgerianPhoneNumber;
use App\Rules\ProfileFields;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Rules\Unique;

/**
 * Member form: identity, account access (status on creation, primary role, institution, media cell, verified e-mail),
 * university profile with dependent faculty → department, public profile and causes.
 *
 * `primary_role`, `is_media_cell` and `email_verified` are not columns: the create and edit pages apply
 * them through AccountAccess. On edit, the status only changes through the account actions, so that the
 * reason is recorded and the member is notified.
 *
 * Institution rules (contract §7.2, §5.3): only national administrators see the institution select (required unless
 * the primary role is `admin`: national administrators have no institution), the administrator roles and the media
 * cell toggle; everyone else gives the teacher or student role inside their own institution. The faculty,
 * department and cause options, and the uniqueness of student and employee numbers, follow the chosen institution.
 * Partner accounts keep their role and have no institution: both fields are hidden and the role is shown read-only.
 * An alumni record shows its member type read-only (it changes through the graduation actions).
 */
class UserForm
{
    /**
     * Algerian mobile numbers, checked after normalisation (the rule shared with registration and the profile page).
     */
    public const string ALGERIAN_PHONE_PATTERN = AlgerianPhoneNumber::PATTERN;

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                static::identitySection(),
                static::accountSection(),
                static::profileSection(),
                static::causesSection(),
            ]);
    }

    protected static function identitySection(): Section
    {
        return Section::make(__('admin.users.sections.identity'))
            ->description(__('admin.users.sections.identity_description'))
            ->icon(Heroicon::OutlinedIdentification)
            ->columnSpan(['lg' => 2])
            ->columns(['default' => 1, 'sm' => 2])
            ->schema([
                TextInput::make('name_ar')
                    ->label(__('models.attributes.name_ar'))
                    ->required()
                    ->maxLength(ProfileFields::NAME_MAX_LENGTH)
                    ->regex(ProfileFields::NAME_AR_PATTERN)
                    ->validationMessages(['regex' => __('admin.users.validation.name_ar_script')])
                    ->extraInputAttributes(['dir' => 'rtl', 'lang' => 'ar']),
                TextInput::make('name')
                    ->label(__('models.attributes.name'))
                    ->required()
                    ->maxLength(ProfileFields::NAME_MAX_LENGTH)
                    ->regex(ProfileFields::NAME_LATIN_PATTERN)
                    ->validationMessages(['regex' => __('admin.users.validation.name_latin_script')])
                    ->extraInputAttributes(['dir' => 'ltr', 'lang' => 'fr']),
                TextInput::make('email')
                    ->label(__('models.attributes.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->mutateStateForValidationUsing(fn (mixed $state): mixed => ProfileFields::normalizeEmail($state))
                    ->dehydrateStateUsing(fn (mixed $state): mixed => ProfileFields::normalizeEmail($state))
                    ->unique(ignoreRecord: true)
                    ->extraInputAttributes(['dir' => 'ltr']),
                Select::make('locale')
                    ->label(__('models.attributes.locale'))
                    ->options(Locale::class)
                    ->default(Locale::Ar->value)
                    ->required(),
                TextInput::make('password')
                    ->label(__('models.attributes.password'))
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->rule(Password::defaults())
                    ->helperText(__('admin.users.fields.password_help'))
                    ->visibleOn('create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->columnSpanFull(),
            ]);
    }

    protected static function accountSection(): Section
    {
        return Section::make(__('admin.users.sections.account'))
            ->icon(Heroicon::OutlinedShieldCheck)
            ->columnSpan(['lg' => 1])
            ->schema([
                Select::make('status')
                    ->label(__('models.attributes.status'))
                    ->options(AccountStatus::class)
                    ->default(AccountStatus::Active->value)
                    ->required()
                    ->disabledOn('edit')
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('admin.users.fields.status_help') : null),
                Select::make('primary_role')
                    ->label(__('admin.users.fields.primary_role'))
                    ->options(fn (?User $record): array => static::primaryRoleOptions($record))
                    ->required()
                    ->live()
                    ->visible(fn (?User $record): bool => ! static::isPartner($record))
                    ->disabled(fn (?User $record): bool => static::isCurrentUser($record)
                        || ($record !== null && $record->isAdministrator() && ! static::actorManagesAdministratorRoles()))
                    ->helperText(fn (?User $record): string => match (true) {
                        static::isCurrentUser($record) => __('admin.users.fields.own_role_help'),
                        ! static::actorManagesAdministratorRoles() => __('admin.users.fields.admin_role_help'),
                        default => __('admin.users.fields.primary_role_help'),
                    }),
                TextEntry::make('partner_role')
                    ->label(__('admin.users.fields.primary_role'))
                    ->state(Role::Partner->getLabel())
                    ->badge()
                    ->color(Role::Partner->getColor())
                    ->helperText(__('admin.users.fields.partner_role_help'))
                    ->visible(fn (?User $record): bool => static::isPartner($record)),
                InstitutionFields::select()
                    ->helperText(__('admin.users.fields.institution_help'))
                    ->required()
                    ->live()
                    ->visible(fn (Get $get, ?User $record): bool => static::actorManagesAdministratorRoles()
                        && ! static::isPartner($record)
                        && static::roleFromState($get('primary_role')) !== Role::Admin)
                    ->afterStateUpdated(function (Get $get, Set $set, mixed $state): void {
                        $set('profile.faculty_id', null);
                        $set('profile.department_id', null);
                        $set('causes', static::keepAllowedCauses($get('causes'), InstitutionFields::resolve($state)));
                    }),
                Toggle::make('is_media_cell')
                    ->label(__('admin.users.fields.media_cell'))
                    ->helperText(__('admin.users.fields.media_cell_help'))
                    ->default(false)
                    ->visible(fn (): bool => static::actorManagesAdministratorRoles()),
                Toggle::make('email_verified')
                    ->label(__('admin.users.fields.email_verified'))
                    ->helperText(__('admin.users.fields.email_verified_help'))
                    ->default(true)
                    ->disabled(fn (?User $record): bool => static::isCurrentUser($record)),
            ]);
    }

    /**
     * One section for the whole profile relationship (university details and public profile), so the
     * profile is loaded and saved by a single layout component. Changing the member type empties the
     * fields that no longer apply (level and student id, or employee id), and they are saved empty.
     * Partner accounts have no profile: the section is hidden for them.
     */
    protected static function profileSection(): Section
    {
        return Section::make(__('admin.users.sections.university'))
            ->description(__('admin.users.sections.university_description'))
            ->icon(Heroicon::OutlinedAcademicCap)
            ->relationship('profile')
            ->visible(fn (mixed $livewire): bool => ! static::isPartner(static::pageUser($livewire)))
            ->columnSpanFull()
            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
            ->schema([
                Select::make('member_type')
                    ->label(__('models.attributes.member_type'))
                    ->options(fn (mixed $record): array => static::memberTypeOptions(static::isAlumniProfile($record)))
                    ->required()
                    ->live()
                    ->disabled(fn (mixed $record): bool => static::isAlumniProfile($record))
                    ->helperText(fn (mixed $record): ?string => static::isAlumniProfile($record) ? __('admin.users.fields.alumni_type_help') : null)
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        if (static::isStudent($get)) {
                            $set('employee_id', null);

                            return;
                        }

                        $set('level', null);
                        $set('student_id', null);
                    }),
                Select::make('level')
                    ->label(__('models.attributes.level'))
                    ->options(AcademicLevel::class)
                    ->visible(fn (Get $get): bool => static::isStudent($get) || static::isAlumni($get))
                    ->disabled(fn (mixed $record): bool => static::isAlumniProfile($record))
                    ->required(fn (Get $get): bool => static::isStudent($get))
                    ->dehydratedWhenHidden(),
                TextInput::make('student_id')
                    ->label(__('models.attributes.student_id'))
                    ->maxLength(ProfileFields::IDENTIFIER_MAX_LENGTH)
                    ->mutateStateForValidationUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->dehydrateStateUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->regex(ProfileFields::IDENTIFIER_PATTERN)
                    ->validationMessages(['regex' => __('profile.validation.identifier')])
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('institution_id', static::institutionFor($get)))
                    ->visible(fn (Get $get): bool => static::isStudent($get) || static::isAlumni($get))
                    ->disabled(fn (mixed $record): bool => static::isAlumniProfile($record))
                    ->required(fn (Get $get): bool => static::isStudent($get))
                    ->dehydratedWhenHidden()
                    ->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('employee_id')
                    ->label(__('models.attributes.employee_id'))
                    ->maxLength(ProfileFields::IDENTIFIER_MAX_LENGTH)
                    ->mutateStateForValidationUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->dehydrateStateUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->regex(ProfileFields::IDENTIFIER_PATTERN)
                    ->validationMessages(['regex' => __('profile.validation.identifier')])
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('institution_id', static::institutionFor($get)))
                    ->visible(fn (Get $get): bool => filled($get('member_type')) && ! static::isStudent($get) && ! static::isAlumni($get))
                    ->dehydratedWhenHidden()
                    ->extraInputAttributes(['dir' => 'ltr']),
                Select::make('faculty_id')
                    ->label(__('models.attributes.faculty'))
                    ->options(fn (Get $get): array => static::facultyOptions(static::institutionFor($get)))
                    ->searchable()
                    ->live()
                    ->visible(fn (Get $get): bool => static::institutionFor($get) !== null)
                    ->afterStateUpdated(fn (Set $set) => $set('department_id', null)),
                Select::make('department_id')
                    ->label(__('models.attributes.department'))
                    ->options(fn (Get $get): array => static::departmentOptions(static::institutionFor($get), $get('faculty_id')))
                    ->searchable()
                    ->visible(fn (Get $get): bool => static::institutionFor($get) !== null)
                    ->helperText(fn (Get $get): ?string => blank($get('faculty_id')) ? __('admin.users.fields.department_help') : null)
                    ->exists(Department::class, 'id', fn (Exists $rule, Get $get): Exists => $rule
                        ->where('faculty_id', $get('faculty_id'))
                        ->where('institution_id', static::institutionFor($get))),
                TextInput::make('phone')
                    ->label(__('models.attributes.phone'))
                    ->tel()
                    ->telRegex(self::ALGERIAN_PHONE_PATTERN)
                    ->maxLength(20)
                    ->mutateStateForValidationUsing(fn (mixed $state): ?string => AlgerianPhoneNumber::normalizeOrNull($state))
                    ->dehydrateStateUsing(fn (mixed $state): ?string => AlgerianPhoneNumber::normalizeOrNull($state))
                    ->helperText(__('admin.users.fields.phone_help'))
                    ->extraInputAttributes(['dir' => 'ltr']),
                Select::make('visibility')
                    ->label(__('models.attributes.visibility'))
                    ->options(ProfileVisibility::class)
                    ->default(ProfileVisibility::Platform->value)
                    ->required(),
                TagsInput::make('skills')
                    ->label(__('models.attributes.skills'))
                    ->helperText(__('admin.users.fields.skills_help', ['max' => static::maxSkills()]))
                    ->rules(['array', 'max:'.static::maxSkills()])
                    ->nestedRecursiveRules(['string', 'max:'.ProfileFields::SKILL_MAX_LENGTH])
                    ->columnSpan(['sm' => 2]),
                Textarea::make('bio')
                    ->label(__('models.attributes.bio'))
                    ->rows(3)
                    ->maxLength(ProfileFields::BIO_MAX_LENGTH)
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Shared causes plus the local causes of the member's institution (contract D9).
     */
    protected static function causesSection(): Section
    {
        return Section::make(__('admin.users.sections.causes'))
            ->description(__('admin.users.sections.causes_description', ['max' => static::maxCauses()]))
            ->icon(Heroicon::OutlinedHeart)
            ->columnSpanFull()
            ->collapsible()
            ->visible(fn (?User $record): bool => ! static::isPartner($record))
            ->schema([
                CheckboxList::make('causes')
                    ->hiddenLabel()
                    ->label(__('admin.users.fields.causes'))
                    ->relationship('causes', 'slug', fn (Builder $query, Get $get): Builder => static::scopeCauses($query, static::institutionFor($get, prefix: ''))
                        ->orderBy('causes.sort_order')
                        ->orderBy('causes.id'))
                    ->getOptionLabelFromRecordUsing(fn (Cause $record): string => $record->name)
                    ->searchable()
                    ->bulkToggleable()
                    ->rules(['array', 'max:'.static::maxCauses()])
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3]),
            ]);
    }

    /**
     * Primary roles the signed-in member may give (AccountAccess::assignableRoles()), plus the record's current role
     * when it is not one of them (the field is then disabled), so its label still shows.
     *
     * @return array<string, string>
     */
    public static function primaryRoleOptions(?User $record = null): array
    {
        $roles = AccountAccess::assignableRoles(static::actor());
        $current = $record?->primaryRole();

        if ($current !== null && $current !== Role::Partner && ! in_array($current, $roles, true)) {
            $roles[] = $current;
        }

        $options = [];

        foreach (Role::primary() as $role) {
            if (in_array($role, $roles, true)) {
                $options[$role->value] = $role->getLabel();
            }
        }

        return $options;
    }

    /**
     * Registrable member types; alumni only for a record that already is one (shown read-only).
     *
     * @return array<string, string>
     */
    protected static function memberTypeOptions(bool $includesAlumni): array
    {
        $options = [];

        foreach (MemberType::cases() as $type) {
            if ($type->isRegistrable() || ($includesAlumni && $type === MemberType::Alumni)) {
                $options[$type->value] = $type->getLabel();
            }
        }

        return $options;
    }

    /**
     * Faculties of one institution. Unscoped on purpose: a national administrator may choose another institution than
     * the one viewed; everyone else always gets their own institution (InstitutionFields::resolve()).
     *
     * @return array<int, string>
     */
    public static function facultyOptions(?int $institutionId): array
    {
        if ($institutionId === null) {
            return [];
        }

        return Faculty::withoutInstitutionScope()
            ->where('institution_id', $institutionId)
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Faculty $faculty): array => [(int) $faculty->getKey() => $faculty->name])
            ->all();
    }

    /**
     * Departments of one faculty of the institution (unscoped for the same reason as facultyOptions()).
     *
     * @return array<int, string>
     */
    public static function departmentOptions(?int $institutionId, mixed $facultyId): array
    {
        if ($institutionId === null || blank($facultyId)) {
            return [];
        }

        return Department::withoutInstitutionScope()
            ->where('institution_id', $institutionId)
            ->where('faculty_id', $facultyId)
            ->ordered()
            ->get()
            ->mapWithKeys(fn (Department $department): array => [(int) $department->getKey() => $department->name])
            ->all();
    }

    /**
     * Shared causes and the local causes of the institution (none of another institution, whatever the view).
     *
     * @param  Builder<Cause>  $query
     * @return Builder<Cause>
     */
    public static function scopeCauses(Builder $query, ?int $institutionId): Builder
    {
        return $query
            ->withoutGlobalScope(InstitutionScope::class)
            ->where(fn (Builder $causes): Builder => $causes
                ->whereNull('causes.institution_id')
                ->when($institutionId !== null, fn (Builder $causes): Builder => $causes->orWhere('causes.institution_id', $institutionId)));
    }

    /**
     * The institution the member belongs to after saving: none for a national administrator, else the national
     * administrator's choice or the signed-in member's own institution. `$prefix` reaches the root of the form from
     * the profile section (`../`).
     */
    public static function institutionFor(Get $get, string $prefix = '../'): ?int
    {
        if (static::actorManagesAdministratorRoles() && static::roleFromState($get($prefix.'primary_role')) === Role::Admin) {
            return null;
        }

        return InstitutionFields::resolve($get($prefix.'institution_id'));
    }

    /**
     * The selected causes that remain allowed in the institution.
     *
     * @return list<int>
     */
    protected static function keepAllowedCauses(mixed $selected, ?int $institutionId): array
    {
        $ids = array_values(array_filter((array) $selected, is_numeric(...)));

        if ($ids === []) {
            return [];
        }

        /** @var list<int> $allowed */
        $allowed = static::scopeCauses(Cause::query(), $institutionId)
            ->whereKey($ids)
            ->pluck('causes.id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        return $allowed;
    }

    public static function roleFromState(mixed $state): ?Role
    {
        if ($state instanceof Role) {
            return $state;
        }

        return is_string($state) ? Role::tryFrom($state) : null;
    }

    protected static function isStudent(Get $get): bool
    {
        return $get->enum('member_type', MemberType::class, isNullable: true) === MemberType::Student;
    }

    protected static function isAlumni(Get $get): bool
    {
        return $get->enum('member_type', MemberType::class, isNullable: true) === MemberType::Alumni;
    }

    /**
     * The stored profile is an alumni profile (the form state is not trusted: the type is read-only for alumni).
     */
    protected static function isAlumniProfile(mixed $record): bool
    {
        return $record instanceof UserProfile && $record->isAlumni();
    }

    protected static function isPartner(?User $record): bool
    {
        return $record?->isPartner() ?? false;
    }

    /**
     * The member edited by the page. Components of the profile relationship receive the profile as `$record`, so the
     * profile section reads the page's record instead.
     */
    protected static function pageUser(mixed $livewire): ?User
    {
        $record = is_object($livewire) && method_exists($livewire, 'getRecord') ? $livewire->getRecord() : null;

        return $record instanceof User ? $record : null;
    }

    protected static function isCurrentUser(?User $record): bool
    {
        $user = static::actor();

        return $record !== null && $user !== null && $user->is($record);
    }

    protected static function actor(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }

    /**
     * Only national administrators grant or remove the administrator roles and the media cell, and choose the
     * institution (AccountAccess enforces it on save).
     */
    protected static function actorManagesAdministratorRoles(): bool
    {
        return AccountAccess::canManageAdministratorRoles(static::actor());
    }

    protected static function maxCauses(): int
    {
        return (int) config('asr.registration.max_causes', 8);
    }

    protected static function maxSkills(): int
    {
        return (int) config('asr.registration.max_skills', 10);
    }
}

<?php

namespace App\Filament\Admin\Resources\Users\Schemas;

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\ProfileVisibility;
use App\Enums\Role;
use App\Filament\Admin\Resources\Users\Support\AccountAccess;
use App\Models\Cause;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Rules\AlgerianPhoneNumber;
use App\Rules\ProfileFields;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Rules\Password;

/**
 * Member form: identity, account access (status on creation, primary role, media cell, verified e-mail),
 * university profile with dependent faculty → department, public profile and causes.
 *
 * `primary_role`, `is_media_cell` and `email_verified` are not columns: the create and edit pages apply
 * them through AccountAccess. On edit, the status only changes through the account actions, so that the
 * reason is recorded and the member is notified. Members without the admin role (delegated Create:User or
 * Update:User) cannot pick the administrator role, nor change the role of an administrator.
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
                    ->options(static::primaryRoleOptions())
                    ->disableOptionWhen(fn (string|int $value): bool => $value === Role::Admin->value && ! static::actorManagesAdminRole())
                    ->required()
                    ->disabled(fn (?User $record): bool => static::isCurrentUser($record)
                        || ($record !== null && $record->isAdmin() && ! static::actorManagesAdminRole()))
                    ->helperText(fn (?User $record): string => match (true) {
                        static::isCurrentUser($record) => __('admin.users.fields.own_role_help'),
                        ! static::actorManagesAdminRole() => __('admin.users.fields.admin_role_help'),
                        default => __('admin.users.fields.primary_role_help'),
                    }),
                Toggle::make('is_media_cell')
                    ->label(__('admin.users.fields.media_cell'))
                    ->helperText(__('admin.users.fields.media_cell_help'))
                    ->default(false),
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
     */
    protected static function profileSection(): Section
    {
        return Section::make(__('admin.users.sections.university'))
            ->description(__('admin.users.sections.university_description'))
            ->icon(Heroicon::OutlinedAcademicCap)
            ->relationship('profile')
            ->columnSpanFull()
            ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
            ->schema([
                Select::make('member_type')
                    ->label(__('models.attributes.member_type'))
                    ->options(MemberType::class)
                    ->required()
                    ->live()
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
                    ->visible(fn (Get $get): bool => static::isStudent($get))
                    ->required(fn (Get $get): bool => static::isStudent($get))
                    ->dehydratedWhenHidden(),
                TextInput::make('student_id')
                    ->label(__('models.attributes.student_id'))
                    ->maxLength(ProfileFields::IDENTIFIER_MAX_LENGTH)
                    ->mutateStateForValidationUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->dehydrateStateUsing(fn (mixed $state): ?string => ProfileFields::normalizeIdentifier($state))
                    ->regex(ProfileFields::IDENTIFIER_PATTERN)
                    ->validationMessages(['regex' => __('profile.validation.identifier')])
                    ->unique(ignoreRecord: true)
                    ->visible(fn (Get $get): bool => static::isStudent($get))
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
                    ->unique(ignoreRecord: true)
                    ->visible(fn (Get $get): bool => filled($get('member_type')) && ! static::isStudent($get))
                    ->dehydratedWhenHidden()
                    ->extraInputAttributes(['dir' => 'ltr']),
                Select::make('faculty_id')
                    ->label(__('models.attributes.faculty'))
                    ->options(fn (): array => Faculty::query()
                        ->ordered()
                        ->get()
                        ->mapWithKeys(fn (Faculty $faculty): array => [$faculty->getKey() => $faculty->name])
                        ->all())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('department_id', null)),
                Select::make('department_id')
                    ->label(__('models.attributes.department'))
                    ->options(fn (Get $get): array => blank($get('faculty_id')) ? [] : Department::query()
                        ->where('faculty_id', $get('faculty_id'))
                        ->ordered()
                        ->get()
                        ->mapWithKeys(fn (Department $department): array => [$department->getKey() => $department->name])
                        ->all())
                    ->searchable()
                    ->helperText(fn (Get $get): ?string => blank($get('faculty_id')) ? __('admin.users.fields.department_help') : null)
                    ->exists(Department::class, 'id', fn (Exists $rule, Get $get): Exists => $rule->where('faculty_id', $get('faculty_id'))),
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

    protected static function causesSection(): Section
    {
        return Section::make(__('admin.users.sections.causes'))
            ->description(__('admin.users.sections.causes_description', ['max' => static::maxCauses()]))
            ->icon(Heroicon::OutlinedHeart)
            ->columnSpanFull()
            ->collapsible()
            ->schema([
                CheckboxList::make('causes')
                    ->hiddenLabel()
                    ->label(__('admin.users.fields.causes'))
                    ->relationship('causes', 'slug', fn (Builder $query): Builder => $query->orderBy('sort_order')->orderBy('id'))
                    ->getOptionLabelFromRecordUsing(fn (Cause $record): string => $record->name)
                    ->searchable()
                    ->bulkToggleable()
                    ->rules(['array', 'max:'.static::maxCauses()])
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function primaryRoleOptions(): array
    {
        $options = [];

        foreach (Role::primary() as $role) {
            $options[$role->value] = $role->getLabel();
        }

        return $options;
    }

    protected static function isStudent(Get $get): bool
    {
        return $get->enum('member_type', MemberType::class, isNullable: true) === MemberType::Student;
    }

    protected static function isCurrentUser(?User $record): bool
    {
        $user = Filament::auth()->user();

        return $record !== null && $user instanceof User && $user->is($record);
    }

    /**
     * Only administrators grant or remove the admin role (AccountAccess enforces it on save).
     */
    protected static function actorManagesAdminRole(): bool
    {
        $user = Filament::auth()->user();

        return AccountAccess::canManageAdminRole($user instanceof User ? $user : null);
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

<?php

namespace App\Filament\Admin\Resources\Users\Tables;

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Enums\Role;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Filament\Admin\Resources\Users\Actions\GraduateAction;
use App\Filament\Admin\Resources\Users\Actions\GraduateBulkAction;
use App\Filament\Admin\Resources\Users\Actions\RevertGraduationAction;
use App\Filament\Admin\Resources\Users\Actions\UserActions;
use App\Models\Department;
use App\Models\Faculty;
use App\Models\User;
use App\Models\UserProfile;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\BaseFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Members table. Searchable by Arabic and Latin names, e-mail, student id and employee id. Dates use the
 * locale's own ISO formats (e.g. "16 نوفمبر 2026", "16 novembre 2026").
 *
 * Rows, filter options and counts are institution-scoped (ADR-041); the institution column and filter appear while
 * every institution is listed. Every bulk action except the export (query-scoped) authorises each record.
 */
class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['roles', 'media', 'institution', 'profile.faculty', 'profile.department']))
            ->defaultSort('created_at', 'desc')
            ->searchable(['name', 'name_ar', 'email', 'profile.student_id', 'profile.employee_id'])
            ->searchPlaceholder(__('admin.users.search_placeholder'))
            ->columns(static::columns())
            ->filters(static::filters())
            ->recordActions([
                ViewAction::make()->iconButton(),
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    UserActions::approve(),
                    UserActions::reject(),
                    UserActions::suspend(),
                    UserActions::reactivate(),
                    UserActions::impersonate(),
                    UserActions::sendPasswordResetLink(),
                    GraduateAction::make(),
                    RevertGraduationAction::make(),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    UserActions::forceDelete(),
                ])
                    ->label(__('admin.common.more_actions'))
                    ->tooltip(__('admin.common.more_actions')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    UserActions::approveBulk(),
                    UserActions::suspendBulk(),
                    GraduateBulkAction::make(),
                    UserActions::exportBulk(),
                    DeleteBulkAction::make()->authorizeIndividualRecords('delete'),
                    RestoreBulkAction::make()->authorizeIndividualRecords('restore'),
                    UserActions::forceDeleteBulk(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUsers)
            ->emptyStateHeading(__('admin.users.empty_state.heading'))
            ->emptyStateDescription(__('admin.users.empty_state.description'));
    }

    /**
     * @return array<Column>
     */
    protected static function columns(): array
    {
        return [
            ImageColumn::make('avatar')
                ->label(__('models.attributes.avatar'))
                ->state(fn (User $record): string => Filament::getUserAvatarUrl($record))
                ->alt(fn (User $record): string => __('admin.users.columns.avatar_alt', ['name' => $record->display_name]))
                ->circular()
                ->imageSize(40)
                ->toggleable(),
            TextColumn::make('display_name')
                ->label(__('models.attributes.display_name'))
                ->state(fn (User $record): string => $record->display_name)
                ->description(fn (User $record): ?string => static::secondaryName($record))
                ->weight(FontWeight::Medium)
                ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy(app()->getLocale() === Locale::Ar->value ? 'name_ar' : 'name', $direction)),
            TextColumn::make('email')
                ->label(__('models.attributes.email'))
                ->copyable()
                ->copyMessage(__('admin.common.copied'))
                ->toggleable(),
            TextColumn::make('roles_list')
                ->label(__('models.attributes.role'))
                ->state(fn (User $record): array => array_values(array_filter([
                    $record->primaryRole(),
                    $record->isMediaCell() ? Role::MediaCell : null,
                ])))
                ->badge(),
            InstitutionFields::column('admin.users.fields.no_institution'),
            TextColumn::make('profile.member_type')
                ->label(__('models.attributes.member_type'))
                ->badge()
                ->toggleable(),
            TextColumn::make('profile.graduation_year')
                ->label(__('models.attributes.graduation_year'))
                ->placeholder(__('admin.common.not_applicable'))
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('faculty')
                ->label(__('models.attributes.faculty'))
                ->state(fn (User $record): ?string => static::facultyShortName($record))
                ->tooltip(fn (User $record): ?string => $record->profile?->faculty?->name)
                ->placeholder(__('admin.common.not_set'))
                ->toggleable(),
            TextColumn::make('profile.level')
                ->label(__('models.attributes.level'))
                ->placeholder(__('admin.common.not_applicable'))
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('status')
                ->label(__('models.attributes.status'))
                ->badge()
                ->sortable(),
            IconColumn::make('email_verified')
                ->label(__('admin.users.columns.verified'))
                ->state(fn (User $record): bool => $record->hasVerifiedEmail())
                ->boolean()
                ->falseColor('warning')
                ->tooltip(fn (User $record): string => $record->hasVerifiedEmail()
                    ? __('admin.users.columns.verified_yes')
                    : __('admin.users.columns.verified_no'))
                ->alignCenter(),
            IconColumn::make('two_factor')
                ->label(__('admin.users.columns.two_factor'))
                ->state(fn (User $record): bool => $record->two_factor_confirmed_at !== null)
                ->boolean()
                ->trueIcon(Heroicon::OutlinedLockClosed)
                ->falseIcon(Heroicon::OutlinedLockOpen)
                ->falseColor('gray')
                ->tooltip(fn (User $record): string => $record->two_factor_confirmed_at !== null
                    ? __('admin.users.columns.two_factor_yes')
                    : __('admin.users.columns.two_factor_no'))
                ->alignCenter()
                ->toggleable(),
            TextColumn::make('created_at')
                ->label(__('admin.users.fields.registered_at'))
                ->isoDate('LL')
                ->isoDateTimeTooltip()
                ->sortable(),
        ];
    }

    /**
     * @return array<BaseFilter>
     */
    protected static function filters(): array
    {
        return [
            InstitutionFields::filter(),
            SelectFilter::make('role')
                ->label(__('models.attributes.role'))
                ->options(Role::class)
                ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null)
                    ? $query
                    : $query->whereHas('roles', fn (Builder $roles): Builder => $roles->where('name', $data['value']))),
            SelectFilter::make('status')
                ->label(__('models.attributes.status'))
                ->options(AccountStatus::class),
            SelectFilter::make('member_type')
                ->label(__('models.attributes.member_type'))
                ->options(MemberType::class)
                ->query(fn (Builder $query, array $data): Builder => static::whereProfile($query, 'member_type', $data['value'] ?? null)),
            SelectFilter::make('faculty')
                ->label(__('models.attributes.faculty'))
                ->options(fn (): array => Faculty::query()
                    ->ordered()
                    ->get()
                    ->mapWithKeys(fn (Faculty $faculty): array => [$faculty->getKey() => $faculty->name])
                    ->all())
                ->searchable()
                ->query(fn (Builder $query, array $data): Builder => static::whereProfile($query, 'faculty_id', $data['value'] ?? null)),
            SelectFilter::make('department')
                ->label(__('models.attributes.department'))
                ->options(fn (): array => static::departmentOptions())
                ->searchable()
                ->query(fn (Builder $query, array $data): Builder => static::whereProfile($query, 'department_id', $data['value'] ?? null)),
            SelectFilter::make('level')
                ->label(__('models.attributes.level'))
                ->options(AcademicLevel::class)
                ->query(fn (Builder $query, array $data): Builder => static::whereProfile($query, 'level', $data['value'] ?? null)),
            SelectFilter::make('graduation_year')
                ->label(__('models.attributes.graduation_year'))
                ->options(fn (): array => static::graduationYearOptions())
                ->query(fn (Builder $query, array $data): Builder => static::whereProfile($query, 'graduation_year', $data['value'] ?? null)),
            TernaryFilter::make('email_verified_at')
                ->label(__('admin.users.filters.verified'))
                ->nullable()
                ->trueLabel(__('admin.users.filters.verified_true'))
                ->falseLabel(__('admin.users.filters.verified_false')),
            TrashedFilter::make(),
        ];
    }

    /**
     * Departments grouped by faculty, for the department filter.
     *
     * @return array<string, array<int, string>>
     */
    public static function departmentOptions(): array
    {
        $options = [];

        $departments = Department::query()
            ->with('faculty')
            ->join('faculties', 'faculties.id', '=', 'departments.faculty_id')
            ->orderBy('faculties.sort_order')
            ->orderBy('faculties.id')
            ->orderBy('departments.sort_order')
            ->orderBy('departments.id')
            ->select('departments.*')
            ->get();

        foreach ($departments as $department) {
            $options[$department->faculty->short_name ?: $department->faculty->name][$department->getKey()] = $department->name;
        }

        return $options;
    }

    /**
     * Graduation years recorded in the institution(s) of the view, newest first.
     *
     * @return array<int, string>
     */
    public static function graduationYearOptions(): array
    {
        return UserProfile::query()
            ->whereNotNull('graduation_year')
            ->distinct()
            ->orderByDesc('graduation_year')
            ->pluck('graduation_year')
            ->mapWithKeys(fn (mixed $year): array => [(int) $year => (string) $year])
            ->all();
    }

    /**
     * @param  Builder<User>  $query
     * @return Builder<User>
     */
    protected static function whereProfile(Builder $query, string $column, mixed $value): Builder
    {
        if (blank($value)) {
            return $query;
        }

        return $query->whereHas('profile', fn (Builder $profile): Builder => $profile->where($column, $value));
    }

    /**
     * The name in the other script, shown beneath the display name.
     */
    protected static function secondaryName(User $record): ?string
    {
        $secondary = app()->getLocale() === Locale::Ar->value ? $record->name : $record->name_ar;

        return filled($secondary) && $secondary !== $record->display_name ? $secondary : null;
    }

    protected static function facultyShortName(User $record): ?string
    {
        $faculty = $record->profile?->faculty;

        if ($faculty === null) {
            return null;
        }

        return filled($faculty->short_name) ? $faculty->short_name : $faculty->name;
    }
}

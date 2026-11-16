<?php

namespace App\Filament\Exports;

use App\Enums\AcademicLevel;
use App\Enums\AccountStatus;
use App\Enums\Locale;
use App\Enums\MemberType;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Members export (CSV and XLSX). Personal contact details (phone) are not selected by default:
 * export only what the report needs (Law 18-07, data minimisation).
 *
 * The rows are those of the institution(s) the exporting member sees: the queued job runs with the institution state
 * of the request that started it (hidden Context, ADR-041), so the export query is scoped like the table.
 */
class UserExporter extends LocalizedExporter
{
    protected static ?string $model = User::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('uuid')
                ->label(__('admin.exports.columns.uuid'))
                ->enabledByDefault(false),
            ExportColumn::make('name_ar')
                ->label(__('models.attributes.name_ar'))
                ->preventFormulaInjection(),
            ExportColumn::make('name')
                ->label(__('models.attributes.name'))
                ->preventFormulaInjection(),
            ExportColumn::make('email')
                ->label(__('models.attributes.email'))
                ->preventFormulaInjection(),
            ExportColumn::make('primary_role')
                ->label(__('admin.users.fields.primary_role'))
                ->state(fn (User $record): ?string => $record->primaryRole()?->getLabel()),
            ExportColumn::make('media_cell')
                ->label(__('admin.users.fields.media_cell'))
                ->state(fn (User $record): string => static::yesNo($record->isMediaCell())),
            ExportColumn::make('institution')
                ->label(__('models.attributes.institution'))
                ->state(fn (User $record): ?string => $record->institution?->name)
                ->preventFormulaInjection(),
            ExportColumn::make('profile.member_type')
                ->label(__('models.attributes.member_type'))
                ->formatStateUsing(fn (?MemberType $state): ?string => $state?->getLabel()),
            ExportColumn::make('faculty')
                ->label(__('models.attributes.faculty'))
                ->state(fn (User $record): ?string => $record->profile?->faculty?->name)
                ->preventFormulaInjection(),
            ExportColumn::make('department')
                ->label(__('models.attributes.department'))
                ->state(fn (User $record): ?string => $record->profile?->department?->name)
                ->preventFormulaInjection(),
            ExportColumn::make('profile.level')
                ->label(__('models.attributes.level'))
                ->formatStateUsing(fn (?AcademicLevel $state): ?string => $state?->getLabel()),
            ExportColumn::make('profile.student_id')
                ->label(__('models.attributes.student_id'))
                ->preventFormulaInjection(),
            ExportColumn::make('profile.employee_id')
                ->label(__('models.attributes.employee_id'))
                ->preventFormulaInjection(),
            ExportColumn::make('profile.graduation_year')
                ->label(__('models.attributes.graduation_year'))
                ->enabledByDefault(false),
            ExportColumn::make('profile.graduated_at')
                ->label(__('models.attributes.graduated_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d'))
                ->enabledByDefault(false),
            ExportColumn::make('profile.phone')
                ->label(__('models.attributes.phone'))
                ->enabledByDefault(false)
                ->preventFormulaInjection(),
            ExportColumn::make('status')
                ->label(__('models.attributes.status'))
                ->formatStateUsing(fn (?AccountStatus $state): ?string => $state?->getLabel()),
            ExportColumn::make('email_verified')
                ->label(__('admin.users.fields.email_verified'))
                ->state(fn (User $record): string => static::yesNo($record->hasVerifiedEmail())),
            ExportColumn::make('two_factor')
                ->label(__('admin.users.fields.two_factor'))
                ->state(fn (User $record): string => static::yesNo($record->two_factor_confirmed_at !== null)),
            ExportColumn::make('locale')
                ->label(__('models.attributes.locale'))
                ->formatStateUsing(fn (?Locale $state): ?string => $state?->getLabel())
                ->enabledByDefault(false),
            ExportColumn::make('created_at')
                ->label(__('admin.users.fields.registered_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d H:i')),
            ExportColumn::make('last_login_at')
                ->label(__('models.attributes.last_login_at'))
                ->formatStateUsing(fn (?CarbonInterface $state): ?string => $state?->format('Y-m-d H:i'))
                ->enabledByDefault(false),
        ];
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public static function modifyQuery(Builder $query): Builder
    {
        return $query->with(['roles', 'institution', 'profile.faculty', 'profile.department']);
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('admin.exports.records.users');
    }
}

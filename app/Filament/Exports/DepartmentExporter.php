<?php

namespace App\Filament\Exports;

use App\Filament\Exports\Concerns\ExportsTranslations;
use App\Models\Department;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Departments export: faculty, one column per language for the name, members count.
 */
class DepartmentExporter extends LocalizedExporter
{
    use ExportsTranslations;

    protected static ?string $model = Department::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('code')
                ->label(__('models.attributes.code')),
            ...static::translationColumns('name', __('admin.fields.name')),
            ExportColumn::make('faculty')
                ->label(__('models.attributes.faculty'))
                ->state(fn (Department $record): string => $record->faculty->name)
                ->preventFormulaInjection(),
            ExportColumn::make('institution')
                ->label(__('models.attributes.institution'))
                ->state(fn (Department $record): ?string => $record->institution?->name)
                ->enabledByDefault(false)
                ->preventFormulaInjection(),
            ExportColumn::make('profiles_count')
                ->label(__('models.attributes.members_count'))
                ->counts('profiles'),
            ExportColumn::make('sort_order')
                ->label(__('models.attributes.sort_order'))
                ->enabledByDefault(false),
            ExportColumn::make('is_active')
                ->label(__('models.attributes.is_active'))
                ->formatStateUsing(fn (mixed $state): string => static::yesNo((bool) $state)),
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
        return $query->with(['faculty', 'institution']);
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('admin.exports.records.departments');
    }
}

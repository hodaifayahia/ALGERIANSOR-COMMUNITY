<?php

namespace App\Filament\Exports;

use App\Filament\Exports\Concerns\ExportsTranslations;
use App\Models\Faculty;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Faculties export: one column per language for the translatable names, plus counts.
 */
class FacultyExporter extends LocalizedExporter
{
    use ExportsTranslations;

    protected static ?string $model = Faculty::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('code')
                ->label(__('models.attributes.code')),
            ExportColumn::make('institution')
                ->label(__('models.attributes.institution'))
                ->state(fn (Faculty $record): ?string => $record->institution?->name)
                ->enabledByDefault(false)
                ->preventFormulaInjection(),
            ...static::translationColumns('name', __('admin.fields.name')),
            ...static::translationColumns('short_name', __('models.attributes.short_name'), enabledByDefault: false),
            ExportColumn::make('departments_count')
                ->label(__('admin.faculties.fields.departments_count'))
                ->counts('departments'),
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
        return $query->with('institution');
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('admin.exports.records.faculties');
    }
}

<?php

namespace App\Filament\Exports;

use App\Filament\Exports\Concerns\ExportsTranslations;
use App\Models\Cause;
use Filament\Actions\Exports\ExportColumn;

/**
 * Causes export: SDG number, one column per language for the name, colour, icon and members count.
 */
class CauseExporter extends LocalizedExporter
{
    use ExportsTranslations;

    protected static ?string $model = Cause::class;

    /**
     * @return array<ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('sdg_number')
                ->label(__('models.attributes.sdg_number')),
            ...static::translationColumns('name', __('admin.fields.name')),
            ...static::translationColumns('short_name', __('models.attributes.short_name'), enabledByDefault: false),
            ExportColumn::make('slug')
                ->label(__('models.attributes.slug'))
                ->enabledByDefault(false),
            ExportColumn::make('color')
                ->label(__('models.attributes.color')),
            ExportColumn::make('icon')
                ->label(__('models.attributes.icon'))
                ->enabledByDefault(false),
            ExportColumn::make('users_count')
                ->label(__('models.attributes.members_count'))
                ->counts('users'),
            ExportColumn::make('sort_order')
                ->label(__('models.attributes.sort_order'))
                ->enabledByDefault(false),
            ExportColumn::make('is_active')
                ->label(__('models.attributes.is_active'))
                ->formatStateUsing(fn (mixed $state): string => static::yesNo((bool) $state)),
        ];
    }

    protected static function exportedRecordsLabel(): string
    {
        return __('admin.exports.records.causes');
    }
}

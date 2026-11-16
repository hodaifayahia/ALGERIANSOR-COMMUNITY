<?php

namespace App\Filament\Exports\Concerns;

use App\Enums\Locale;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Database\Eloquent\Model;

/**
 * One export column per supported language for a translatable attribute (spatie/laravel-translatable),
 * without falling back to Arabic, so missing translations stay visible in the file.
 */
trait ExportsTranslations
{
    /**
     * @return list<ExportColumn>
     */
    protected static function translationColumns(string $attribute, string $label, bool $enabledByDefault = true): array
    {
        return array_map(
            static fn (Locale $locale): ExportColumn => ExportColumn::make("{$attribute}_{$locale->value}")
                ->label(__('admin.exports.translated_column', ['column' => $label, 'language' => $locale->getLabel()]))
                ->state(static fn (Model $record): ?string => static::translationOf($record, $attribute, $locale))
                ->enabledByDefault($enabledByDefault)
                ->preventFormulaInjection(),
            Locale::cases(),
        );
    }

    protected static function translationOf(Model $record, string $attribute, Locale $locale): ?string
    {
        if (! method_exists($record, 'getTranslation')) {
            return null;
        }

        $value = $record->getTranslation($attribute, $locale->value, false);

        return is_string($value) && $value !== '' ? $value : null;
    }
}

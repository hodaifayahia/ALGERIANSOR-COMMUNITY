<?php

namespace App\Filament\Admin\Resources\Support;

use App\Enums\Locale;
use Closure;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Illuminate\Database\Eloquent\Model;
use SolutionForest\FilamentTranslateField\Forms\Component\Translate;

/**
 * Form and infolist building blocks for translatable attributes (spatie/laravel-translatable):
 * one tab per language, Arabic first and required, French and English optional (content falls back
 * to Arabic). Each field gets the language and writing direction of its tab.
 */
final class Translations
{
    /**
     * @param  Closure(string $locale, bool $isRequired): array<Component>  $fields  Fields of one language tab
     */
    public static function form(Closure $fields): Translate
    {
        return Translate::make()
            ->locales(Locale::values())
            ->localeLabels(fn (): array => self::localeLabels())
            ->schema(fn (string $locale): array => array_map(
                static fn (Component $field): Component => method_exists($field, 'extraInputAttributes')
                    ? $field->extraInputAttributes(['lang' => $locale, 'dir' => Locale::from($locale)->direction()], merge: true)
                    : $field,
                $fields($locale, $locale === Locale::Ar->value),
            ))
            ->suffixLocaleLabel()
            ->columnSpanFull();
    }

    /**
     * One infolist entry per language for a translatable attribute, without fallback.
     *
     * @return list<TextEntry>
     */
    public static function entries(string $attribute, string $label): array
    {
        return array_map(
            static fn (Locale $locale): TextEntry => TextEntry::make("{$attribute}_{$locale->value}")
                ->label(__('admin.fields.translated', ['field' => $label, 'language' => $locale->getLabel()]))
                ->state(static fn (Model $record): ?string => self::translation($record, $attribute, $locale))
                ->placeholder(__('admin.fields.translation_missing'))
                ->extraAttributes(['lang' => $locale->value, 'dir' => $locale->direction()]),
            Locale::cases(),
        );
    }

    /**
     * @return array<string, string>
     */
    public static function localeLabels(): array
    {
        $labels = [];

        foreach (Locale::cases() as $locale) {
            $labels[$locale->value] = $locale->getLabel();
        }

        return $labels;
    }

    protected static function translation(Model $record, string $attribute, Locale $locale): ?string
    {
        if (! method_exists($record, 'getTranslation')) {
            return null;
        }

        $value = $record->getTranslation($attribute, $locale->value, false);

        return is_string($value) && $value !== '' ? $value : null;
    }
}

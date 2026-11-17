<?php

namespace App\Filament\Support;

use App\Enums\Locale;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;

/**
 * One input per locale for a translatable value (`<path>.ar`, `<path>.fr`, `<path>.en`), side by side: Arabic first
 * (right to left, required unless stated otherwise), then French and English (optional, left to right). Empty
 * translations fall back to Arabic wherever they are shown. Shared by the settings pages and the section forms.
 */
final class TranslatableFieldset
{
    public static function make(string $path, string $label, int $maxLength = 255, bool $multiline = false, bool $required = true): Fieldset
    {
        $inputs = [];

        foreach (Locale::cases() as $locale) {
            $input = $multiline
                ? Textarea::make("{$path}.{$locale->value}")->rows(3)
                : TextInput::make("{$path}.{$locale->value}");

            $inputs[] = $input
                ->label($locale->getLabel())
                ->validationAttribute(__('settings.common.translation_attribute', [
                    'field' => $label,
                    'locale' => $locale->getLabel(),
                ]))
                ->required($required && $locale === Locale::Ar)
                ->maxLength($maxLength)
                ->extraInputAttributes([
                    'dir' => $locale->direction(),
                    'lang' => $locale->value,
                ]);
        }

        return Fieldset::make($label)
            ->key(str_replace('.', '-', $path).'-translations', isInheritable: false)
            ->columns(['default' => 1, 'lg' => 3])
            ->schema($inputs);
    }
}

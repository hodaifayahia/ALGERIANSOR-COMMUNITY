<?php

namespace App\Enums\Concerns;

use Illuminate\Support\Str;

/**
 * Translated labels for string-backed enums: `enums.<enum_snake>.<value>` in lang/{ar,fr,en}/enums.php.
 *
 * @phpstan-require-implements \BackedEnum
 */
trait HasTranslatedLabel
{
    /**
     * The translation group of the enum inside `enums.php`, e.g. `academic_level` for `AcademicLevel`.
     */
    public static function translationGroup(): string
    {
        return Str::snake(class_basename(static::class));
    }

    public function getLabel(): string
    {
        $key = 'enums.'.static::translationGroup().'.'.$this->value;
        $label = __($key);

        return is_string($label) ? $label : $key;
    }

    /**
     * Value => translated label pairs, in declaration order (handy for selects and Inertia props).
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (static::cases() as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, static::cases());
    }
}

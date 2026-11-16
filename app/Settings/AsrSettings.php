<?php

namespace App\Settings;

use App\Enums\Locale;
use Spatie\LaravelSettings\Settings;
use Throwable;

/**
 * Base class of the ASR settings.
 *
 * Translatable values are arrays keyed by locale (`ar` required, `fr`/`en` optional); read them with
 * translated(), which falls back to Arabic. defaults() mirrors the values seeded by the settings
 * migrations, and resolveSafely() never throws (fresh install, missing settings table…).
 */
abstract class AsrSettings extends Settings
{
    /**
     * The values seeded by the settings migration of this class.
     *
     * @return array<string, mixed>
     */
    abstract public static function defaults(): array;

    /**
     * The value of a translatable property in the given (or current) locale, falling back to Arabic,
     * then to any filled translation. Non-array properties are returned as strings.
     */
    public function translated(string $property, ?string $locale = null): string
    {
        return static::pickTranslation($this->{$property}, $locale);
    }

    /**
     * The resolved settings, or null when they cannot be loaded (no settings table, missing properties…).
     * Use it while configuring panels or rendering shared props, together with defaults().
     */
    public static function resolveSafely(): ?static
    {
        try {
            /** @var static $settings */
            $settings = app(static::class);
            $settings->toArray();

            return $settings;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * A property read safely: the stored value, or the default when the settings cannot be loaded.
     */
    public static function valueOrDefault(string $property): mixed
    {
        $settings = static::resolveSafely();

        if ($settings !== null) {
            return $settings->{$property};
        }

        return static::defaults()[$property] ?? null;
    }

    /**
     * Like translated(), but safe to call when the settings cannot be loaded (uses defaults()).
     */
    public static function translatedOrDefault(string $property, ?string $locale = null): string
    {
        return static::pickTranslation(static::valueOrDefault($property), $locale);
    }

    protected static function pickTranslation(mixed $value, ?string $locale): string
    {
        if (! is_array($value)) {
            return is_scalar($value) ? (string) $value : '';
        }

        $locale ??= app()->getLocale();

        foreach ([$locale, Locale::Ar->value] as $candidate) {
            $translation = $value[$candidate] ?? null;

            if (is_string($translation) && trim($translation) !== '') {
                return $translation;
            }
        }

        foreach ($value as $translation) {
            if (is_string($translation) && trim($translation) !== '') {
                return $translation;
            }
        }

        return '';
    }
}

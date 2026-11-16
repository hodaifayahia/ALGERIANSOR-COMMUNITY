<?php

namespace Database\Seeders\Support;

use Illuminate\Database\Eloquent\Model;
use JsonException;
use RuntimeException;

/**
 * Reads the seed datasets of database/data/*.json.
 */
final class SeedData
{
    /**
     * @return array<string, mixed>
     *
     * @throws RuntimeException when the file is missing or is not a JSON object
     */
    public static function load(string $file): array
    {
        $path = database_path('data/'.$file);

        if (! is_file($path)) {
            throw new RuntimeException("Seed dataset [database/data/{$file}] is missing.");
        }

        try {
            $decoded = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException("Seed dataset [database/data/{$file}] is not valid JSON: {$exception->getMessage()}", previous: $exception);
        }

        if (! is_array($decoded)) {
            throw new RuntimeException("Seed dataset [database/data/{$file}] must contain a JSON object.");
        }

        return $decoded;
    }

    /**
     * A translations object ({"ar": "…", "fr": "…", "en": "…"}) reduced to its filled string values.
     *
     * @return array<string, string>
     */
    public static function translations(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        $translations = [];

        foreach ($value as $locale => $text) {
            if (is_string($locale) && is_string($text) && trim($text) !== '') {
                $translations[$locale] = trim($text);
            }
        }

        return $translations;
    }

    /**
     * Set a translatable attribute from seed translations. Empty translations leave the column NULL
     * (spatie/laravel-translatable would otherwise store `{"ar":null}`).
     *
     * @param  array<string, string>  $translations
     */
    public static function fillTranslations(Model $model, string $attribute, array $translations): void
    {
        if (! method_exists($model, 'setTranslations') || ! method_exists($model, 'forgetTranslations')) {
            throw new RuntimeException('The model ['.$model::class.'] is not translatable.');
        }

        if ($translations !== []) {
            $model->setTranslations($attribute, $translations);

            return;
        }

        if ($model->exists) {
            $model->forgetTranslations($attribute, asNull: true);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function list(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, 'is_array'));
    }
}

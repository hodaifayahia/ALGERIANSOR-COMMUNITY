<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Spatie's LogsActivity with database-independent raw JSON values (`useAttributeRawValues()`, the translations).
 *
 * The "old" values of an update come from the model in memory (JSON as Laravel encoded it) and the new ones from a
 * fresh query. MySQL stores JSON columns in a binary form and returns them normalized (keys sorted, other spacing),
 * so with logOnlyDirty() every untouched translation looked changed. Raw JSON values are therefore logged in one
 * canonical form: keys sorted, unescaped Unicode and slashes (ADR-132).
 *
 * @phpstan-require-extends Model
 */
trait LogsTranslatableActivity
{
    use LogsActivity {
        resolveAttributeValue as protected resolveActivityAttributeValue;
    }

    /**
     * @return array<string, mixed>
     */
    protected static function resolveAttributeValue(Model $model, string $attribute, LogOptions $options): array
    {
        $resolved = static::resolveActivityAttributeValue($model, $attribute, $options);
        $value = $resolved[$attribute] ?? null;

        if (! in_array($attribute, $options->attributeRawValues, true) || ! is_string($value)) {
            return $resolved;
        }

        $decoded = json_decode($value, true);

        if (! is_array($decoded)) {
            return $resolved;
        }

        return [$attribute => (string) json_encode(self::sortJsonKeys($decoded), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
    }

    /**
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    private static function sortJsonKeys(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(fn (mixed $item): mixed => is_array($item) ? self::sortJsonKeys($item) : $item, $value);
    }
}

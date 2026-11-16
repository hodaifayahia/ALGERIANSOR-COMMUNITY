<?php

namespace App\Providers;

use App\Settings\BrandingSettings;
use BackedEnum;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Spatie\LaravelSettings\Events\SavingSettings;
use Spatie\LaravelSettings\Events\SettingsSaved;
use Spatie\LaravelSettings\Settings;
use WeakMap;

/**
 * Applies saved settings (owned by B5; the pages live in App\Filament\Admin\Pages\Settings).
 *
 *  - Audit trail: every Settings::save() that changes something writes one activity log entry
 *    (log `settings`, event and description `updated`, no subject, causer = the signed-in user) with the
 *    changed properties only in `attribute_changes` (`attributes` = new values, `old` = previous values)
 *    and `properties` = {group, settings}. Encrypted properties are redacted. Settings migrations do not
 *    go through Settings::save() and are not logged.
 *  - Brand palette: saving BrandingSettings forgets the cache key BRAND_PALETTE_CACHE_KEY, where the theme
 *    may cache the palette generated from the brand colours. Code that caches other derived values can
 *    listen to Spatie\LaravelSettings\Events\SettingsSaved the same way.
 */
class SettingsServiceProvider extends ServiceProvider
{
    public const string ACTIVITY_LOG = 'settings';

    public const string ACTIVITY_EVENT = 'updated';

    public const string BRAND_PALETTE_CACHE_KEY = 'asr.branding.palette';

    public const string REDACTED = '[redacted]';

    /**
     * Changes computed while saving (SavingSettings), logged once the save succeeded (SettingsSaved).
     *
     * @var WeakMap<Settings, array{attributes: array<string, mixed>, old: array<string, mixed>}>|null
     */
    private ?WeakMap $pendingChanges = null;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(SavingSettings::class, function (SavingSettings $event): void {
            $this->pendingChanges()[$event->settings] = $this->changesOf($event);
        });

        Event::listen(SettingsSaved::class, function (SettingsSaved $event): void {
            $this->logChanges($event->settings);

            if ($event->settings instanceof BrandingSettings) {
                Cache::forget(self::BRAND_PALETTE_CACHE_KEY);
            }
        });
    }

    /**
     * @return WeakMap<Settings, array{attributes: array<string, mixed>, old: array<string, mixed>}>
     */
    private function pendingChanges(): WeakMap
    {
        return $this->pendingChanges ??= new WeakMap;
    }

    /**
     * The properties whose stored value changes, with their new and previous values.
     *
     * @return array{attributes: array<string, mixed>, old: array<string, mixed>}
     */
    private function changesOf(SavingSettings $event): array
    {
        $previousValues = $event->originalValues?->all() ?? [];
        $encrypted = $event->settings::encrypted();

        $attributes = [];
        $old = [];

        foreach ($event->properties->all() as $name => $value) {
            $previous = $previousValues[$name] ?? null;

            if ($this->comparable($value) === $this->comparable($previous)) {
                continue;
            }

            $isEncrypted = in_array($name, $encrypted, true);

            $attributes[$name] = $isEncrypted ? self::REDACTED : $value;
            $old[$name] = $isEncrypted ? self::REDACTED : $previous;
        }

        return ['attributes' => $attributes, 'old' => $old];
    }

    private function logChanges(Settings $settings): void
    {
        $pendingChanges = $this->pendingChanges();
        $changes = $pendingChanges[$settings] ?? null;
        unset($pendingChanges[$settings]);

        if ($changes === null || $changes['attributes'] === []) {
            return;
        }

        activity(self::ACTIVITY_LOG)
            ->event(self::ACTIVITY_EVENT)
            ->withChanges($changes)
            ->withProperties([
                'group' => $settings::group(),
                'settings' => $settings::class,
            ])
            ->log(self::ACTIVITY_EVENT);
    }

    /**
     * A value normalised for change detection: blank strings as null, maps compared regardless of key order,
     * enums, dates and arrayables by value.
     */
    private function comparable(mixed $value): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        }

        if (is_array($value)) {
            $value = array_map(fn (mixed $item): mixed => $this->comparable($item), $value);

            if (! array_is_list($value)) {
                ksort($value);
            }

            return $value;
        }

        if (is_string($value) && trim($value) === '') {
            return null;
        }

        return $value;
    }
}

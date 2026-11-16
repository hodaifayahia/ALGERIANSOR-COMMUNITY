<?php

use App\Filament\Admin\Resources\Activities\Support\ActivityPresenter;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

/*
 * lang/{ar,fr,en}/admin.php: identical keys, no empty value, and every key used by the admin
 * resources, widgets, exports and notifications exists in every language.
 */

dataset('locales', ['ar', 'fr', 'en']);

it('has the same keys in Arabic, French and English', function (): void {
    $keys = [];

    foreach (['ar', 'fr', 'en'] as $locale) {
        $keys[$locale] = array_keys(Arr::dot(require lang_path("{$locale}/admin.php")));
        sort($keys[$locale]);
    }

    expect($keys['fr'])->toBe($keys['ar'])
        ->and($keys['en'])->toBe($keys['ar']);
});

it('leaves no translation empty', function (string $locale): void {
    foreach (Arr::dot(require lang_path("{$locale}/admin.php")) as $key => $value) {
        expect($value)->toBeString("{$locale}/admin.{$key} must be a string")
            ->and(trim((string) $value))->not->toBe('', "{$locale}/admin.{$key} is empty");
    }
})->with('locales');

it('labels every audit event', function (string $locale): void {
    foreach (ActivityPresenter::EVENTS as $event) {
        expect(Lang::has("admin.activities.events.{$event}", $locale, false))->toBeTrue("Missing {$locale} label for the [{$event}] event");
    }
})->with('locales');

it('translates every admin key used in the code', function (string $locale): void {
    $paths = [
        app_path('Filament/Admin'),
        app_path('Filament/Exports'),
        app_path('Notifications/Admin'),
        app_path('Providers/AdministrationServiceProvider.php'),
        app_path('Providers/Filament/AdminPanelProvider.php'),
        resource_path('views/filament/admin'),
    ];

    $files = collect($paths)->flatMap(fn (string $path): array => is_dir($path) ? File::allFiles($path) : [new SplFileInfo($path)]);

    $keys = $files
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all("/__\\(\\s*'(admin\\.[a-z0-9_.]+)'/", (string) file_get_contents($file->getPathname()), $matches);

            return $matches[1];
        })
        ->unique()
        ->values();

    expect($keys)->not->toBeEmpty();

    foreach ($keys as $key) {
        expect(Lang::has($key, $locale, false))->toBeTrue("Missing {$locale} translation [{$key}]");
    }
})->with('locales');

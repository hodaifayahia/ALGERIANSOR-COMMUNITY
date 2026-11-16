<?php

use App\Filament\Partner\Pages\Dashboard;
use App\Models\Organization;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Lang;

/*
 * lang/{ar,fr,en}/partners.php: identical keys, no empty value, every key used by the partner portal exists in every
 * language, and the copy follows contract §7.7 (no claim about the company, no number).
 */

dataset('partner locales', ['ar', 'fr', 'en']);

it('has the same keys in Arabic, French and English', function (): void {
    $keys = [];

    foreach (['ar', 'fr', 'en'] as $locale) {
        $keys[$locale] = array_keys(Arr::dot(require lang_path("{$locale}/partners.php")));
        sort($keys[$locale]);
    }

    expect($keys['fr'])->toBe($keys['ar'])
        ->and($keys['en'])->toBe($keys['ar']);
});

it('leaves no translation empty', function (string $locale): void {
    foreach (Arr::dot(require lang_path("{$locale}/partners.php")) as $key => $value) {
        expect($value)->toBeString("{$locale}/partners.{$key} must be a string")
            ->and(trim((string) $value))->not->toBe('', "{$locale}/partners.{$key} is empty");
    }
})->with('partner locales');

it('translates every partners key used in the code', function (string $locale): void {
    $paths = [
        app_path('Filament/Admin/Resources/Organizations'),
        app_path('Filament/Admin/Resources/PartnerApplications'),
        app_path('Filament/Admin/Widgets/PendingPartnerApplications.php'),
        app_path('Filament/Partner'),
        app_path('Actions/Partners'),
        app_path('Notifications/Partners/PartnerApplicationApproved.php'),
        app_path('Notifications/Partners/PartnerApplicationRejected.php'),
        resource_path('views/filament/partner'),
    ];

    $files = collect($paths)->flatMap(fn (string $path): array => is_dir($path) ? File::allFiles($path) : [new SplFileInfo($path)]);

    $keys = $files
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all("/__\\(\\s*['\"](partners\\.[a-z0-9_.]+)['\"]/", (string) file_get_contents($file->getPathname()), $matches);

            return $matches[1];
        })
        ->reject(fn (string $key): bool => str_ends_with($key, '.'))
        ->unique()
        ->values();

    expect($keys)->not->toBeEmpty();

    foreach ($keys as $key) {
        expect(Lang::has($key, $locale, false))->toBeTrue("Missing {$locale} translation [{$key}]");
    }
})->with('partner locales');

it('translates the keys built from the partner configuration', function (string $locale): void {
    foreach (Organization::SOCIAL_NETWORKS as $network) {
        expect(Lang::has("partners.organizations.social.{$network}", $locale, false))->toBeTrue();
    }

    foreach (Dashboard::COMING_NEXT as $item) {
        expect(Lang::has("partners.dashboard.coming_next.items.{$item['key']}.title", $locale, false))->toBeTrue()
            ->and(Lang::has("partners.dashboard.coming_next.items.{$item['key']}.description", $locale, false))->toBeTrue();
    }

    foreach (['logo', 'description', 'website', 'email'] as $item) {
        expect(Lang::has("partners.dashboard.completeness.items.{$item}.label", $locale, false))->toBeTrue();
    }
})->with('partner locales');

it('makes no claim about the company and quotes no number (contract §7.7)', function (string $locale): void {
    foreach (Arr::dot(require lang_path("{$locale}/partners.php")) as $key => $value) {
        $text = preg_replace('/:[a-z_]+/i', '', (string) $value);

        expect($text)->not->toContain('ALGERIANSOR', "{$locale}/partners.{$key} names the company")
            ->and(preg_match('/[0-9٠-٩]/u', (string) $text))->toBe(0, "{$locale}/partners.{$key} contains a number")
            ->and($text)->not->toContain('[TO FILL', "{$locale}/partners.{$key} has a placeholder to fill");
    }
})->with('partner locales');

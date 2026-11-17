<?php

use App\Settings\BrandingSettings;
use App\Settings\CompanyProfileSettings;
use App\Settings\FeatureSettings;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\PublicSiteSettings;
use App\Settings\RegistrationSettings;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;

dataset('settings locales', ['ar', 'fr', 'en']);

it('has the same settings translation keys in Arabic, French and English', function (): void {
    $keys = [];

    foreach (['ar', 'fr', 'en'] as $locale) {
        $keys[$locale] = array_keys(Arr::dot(require lang_path("{$locale}/settings.php")));
        sort($keys[$locale]);
    }

    expect($keys['fr'])->toBe($keys['ar'])
        ->and($keys['en'])->toBe($keys['ar']);
});

it('leaves no settings translation empty', function (string $locale): void {
    foreach (Arr::dot(require lang_path("{$locale}/settings.php")) as $key => $value) {
        expect($value)->toBeString("{$locale}/settings.{$key} must be a string")
            ->and(trim((string) $value))->not->toBe('', "{$locale}/settings.{$key} is empty");
    }
})->with('settings locales');

it('names every settings group, module and social network', function (string $locale): void {
    $keys = [];

    foreach ([GeneralSettings::class, BrandingSettings::class, HomepageSettings::class, RegistrationSettings::class, FeatureSettings::class, CompanyProfileSettings::class, PublicSiteSettings::class] as $settings) {
        $keys[] = 'settings.groups.'.$settings::group();
    }

    foreach (FeatureSettings::FEATURES as $feature) {
        $keys[] = "settings.features.modules.{$feature}.label";
        $keys[] = "settings.features.modules.{$feature}.description";
    }

    foreach (GeneralSettings::socialNetworks() as $network) {
        $keys[] = "settings.general.social.{$network}";
    }

    foreach ($keys as $key) {
        expect(Lang::has($key, $locale, false))->toBeTrue("Missing {$locale} translation [{$key}]");
    }
})->with('settings locales');

<?php

use App\Settings\AsrSettings;
use App\Settings\BrandingSettings;
use App\Settings\CompanyProfileSettings;
use App\Settings\FeatureSettings;
use App\Settings\GeneralSettings;
use App\Settings\HomepageSettings;
use App\Settings\PublicSiteSettings;
use App\Settings\RegistrationSettings;
use Illuminate\Support\Facades\Schema;

dataset('settings classes', [
    'general' => [GeneralSettings::class, 'general'],
    'branding' => [BrandingSettings::class, 'branding'],
    'homepage' => [HomepageSettings::class, 'homepage'],
    'registration' => [RegistrationSettings::class, 'registration'],
    'features' => [FeatureSettings::class, 'features'],
    'company profile' => [CompanyProfileSettings::class, 'company_profile'],
    'public site' => [PublicSiteSettings::class, 'public_site'],
]);

test('settings classes are registered with their group', function (string $class, string $group): void {
    expect(config('settings.settings'))->toContain($class)
        ->and($class::group())->toBe($group)
        ->and(app($class))->toBeInstanceOf(AsrSettings::class);
})->with('settings classes');

test('the settings migrations store the documented defaults', function (string $class): void {
    /** @var class-string<AsrSettings> $class */
    expect(app($class)->toArray())->toEqual($class::defaults());
})->with('settings classes');

test('the general defaults name the platform in three languages', function (): void {
    $general = app(GeneralSettings::class);

    expect($general->translated('site_name', 'ar'))->toBe('منصة المسؤولية الاجتماعية الجزائرية')
        ->and($general->translated('site_name', 'fr'))->toBe('Plateforme de la Responsabilité Sociale Algérienne')
        ->and($general->translated('site_name', 'en'))->toBe('Algerian Social Responsibility Platform')
        ->and($general->translated('site_short_name'))->toBe('ASR')
        ->and($general->translated('tagline', 'en'))->toBe('Learn it, live it, prove it')
        ->and(array_keys($general->social_links))->toEqualCanonicalizing(GeneralSettings::socialNetworks());
});

test('branding defaults to the brand anchors', function (): void {
    expect(app(BrandingSettings::class)->toArray())->toBe([
        'primary_color' => '#0E7C86',
        'secondary_color' => '#1F6F4A',
        'accent_color' => '#C8892B',
    ]);
});

test('translated values follow the current locale and fall back to Arabic', function (): void {
    $homepage = app(HomepageSettings::class);
    $homepage->hero_title = ['ar' => 'عنوان', 'fr' => '', 'en' => 'Title'];

    app()->setLocale('en');
    expect($homepage->translated('hero_title'))->toBe('Title');

    app()->setLocale('fr');
    expect($homepage->translated('hero_title'))->toBe('عنوان')
        ->and($homepage->translated('hero_title', 'de'))->toBe('عنوان')
        ->and($homepage->translated('show_values_block'))->toBe('1');
});

test('translated values fall back to any filled translation when Arabic is missing', function (): void {
    $general = app(GeneralSettings::class);
    $general->tagline = ['fr' => 'Apprendre'];

    expect($general->translated('tagline', 'en'))->toBe('Apprendre');
});

test('feature toggles are all on and unknown features are off', function (): void {
    $features = app(FeatureSettings::class);

    foreach (FeatureSettings::FEATURES as $feature) {
        expect($features->enabled($feature))->toBeTrue();
    }

    $features->messaging = false;

    expect($features->enabled('messaging'))->toBeFalse()
        ->and($features->enabled('teleportation'))->toBeFalse();
});

test('registration settings keep only the platform-wide switch (ADR-043)', function (): void {
    $registration = app(RegistrationSettings::class);

    expect($registration->registration_open)->toBeTrue()
        ->and($registration->toArray())->toBe(['registration_open' => true]);
});

test('saved settings are read back', function (): void {
    $branding = app(BrandingSettings::class);
    $branding->primary_color = '#123456';
    $branding->save();

    expect(app(BrandingSettings::class)->refresh()->primary_color)->toBe('#123456');
});

test('settings resolve safely and fall back to defaults when the store is missing', function (): void {
    expect(GeneralSettings::resolveSafely())->toBeInstanceOf(GeneralSettings::class);

    Schema::drop('settings');
    app()->forgetScopedInstances();

    expect(GeneralSettings::resolveSafely())->toBeNull()
        ->and(GeneralSettings::translatedOrDefault('site_name', 'en'))->toBe('Algerian Social Responsibility Platform')
        ->and(BrandingSettings::valueOrDefault('primary_color'))->toBe('#0E7C86')
        ->and(FeatureSettings::valueOrDefault('events'))->toBeTrue();
});

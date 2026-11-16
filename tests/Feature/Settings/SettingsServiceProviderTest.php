<?php

use App\Filament\Admin\Pages\Settings\ManageBrandingSettings;
use App\Filament\Admin\Pages\Settings\ManageGeneralSettings;
use App\Models\User;
use App\Providers\SettingsServiceProvider;
use App\Settings\BrandingSettings;
use App\Settings\FeatureSettings;
use App\Settings\HomepageSettings;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelSettings\Settings;

/**
 * A settings class with an encrypted property, used only to check that secrets never reach the activity log.
 */
final class EncryptedSettingsFixture extends Settings
{
    public ?string $api_token;

    public static function group(): string
    {
        return 'encrypted_settings_fixture';
    }

    public static function encrypted(): array
    {
        return ['api_token'];
    }
}

it('logs the changed settings with the administrator who saved them', function (): void {
    $admin = User::factory()->admin()->withTwoFactor()->create();
    $this->actingAs($admin);
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageBrandingSettings::class)
        ->fillForm(['primary_color' => '#0b5f66'])
        ->call('save')
        ->assertHasNoFormErrors();

    $activity = Activity::query()->inLog('settings')->sole();

    expect($activity->event)->toBe('updated')
        ->and($activity->description)->toBe('updated')
        ->and($activity->subject_type)->toBeNull()
        ->and($activity->causer?->is($admin))->toBeTrue()
        ->and($activity->attribute_changes?->toArray())->toBe([
            'attributes' => ['primary_color' => '#0B5F66'],
            'old' => ['primary_color' => '#0E7C86'],
        ])
        ->and($activity->properties?->toArray())->toBe([
            'group' => 'branding',
            'settings' => BrandingSettings::class,
        ]);
});

it('does not log a save that changes nothing', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());
    Filament::setCurrentPanel('admin');

    Livewire::test(ManageGeneralSettings::class)
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Activity::query()->inLog('settings')->count())->toBe(0);
});

it('logs settings saved outside the admin pages without a causer', function (): void {
    $features = app(FeatureSettings::class);
    $features->news = false;
    $features->save();

    $activity = Activity::query()->inLog('settings')->sole();

    expect($activity->causer_id)->toBeNull()
        ->and($activity->attribute_changes?->toArray())->toBe([
            'attributes' => ['news' => false],
            'old' => ['news' => true],
        ])
        ->and($activity->properties?->toArray())->toBe([
            'group' => 'features',
            'settings' => FeatureSettings::class,
        ]);
});

it('redacts encrypted settings in the activity log', function (): void {
    $settings = new EncryptedSettingsFixture(['api_token' => 'previous-secret-token']);
    $settings->api_token = 'next-secret-token';
    $settings->save();

    $activity = Activity::query()->inLog('settings')->sole();

    expect($activity->attribute_changes?->toArray())->toBe([
        'attributes' => ['api_token' => SettingsServiceProvider::REDACTED],
        'old' => ['api_token' => SettingsServiceProvider::REDACTED],
    ])
        ->and(json_encode($activity->getAttributes()))->not->toContain('secret-token');
});

it('forgets the cached brand palette when the brand colours are saved', function (): void {
    Cache::put(SettingsServiceProvider::BRAND_PALETTE_CACHE_KEY, ['primary' => ['600' => '#0E7C86']], 3600);

    $branding = app(BrandingSettings::class);
    $branding->primary_color = '#0B5F66';
    $branding->save();

    expect(Cache::has(SettingsServiceProvider::BRAND_PALETTE_CACHE_KEY))->toBeFalse();
});

it('keeps the cached brand palette when other settings are saved', function (): void {
    Cache::put(SettingsServiceProvider::BRAND_PALETTE_CACHE_KEY, ['primary' => ['600' => '#0E7C86']], 3600);

    $homepage = app(HomepageSettings::class);
    $homepage->show_live_counters = false;
    $homepage->save();

    expect(Cache::has(SettingsServiceProvider::BRAND_PALETTE_CACHE_KEY))->toBeTrue();
});

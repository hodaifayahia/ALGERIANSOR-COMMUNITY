<?php

use App\Filament\Admin\Pages\Settings\ManageBrandingSettings;
use App\Models\User;
use App\Settings\BrandingSettings;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    Filament::setCurrentPanel('admin');
});

it('saves the brand colours as uppercase hex codes', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageBrandingSettings::class)
        ->fillForm([
            'primary_color' => '#0b5f66',
            'secondary_color' => '#2d875c',
            'accent_color' => '#AB710E',
        ])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified(__('settings.notifications.saved'));

    expect(app(BrandingSettings::class)->refresh()->toArray())->toBe([
        'primary_color' => '#0B5F66',
        'secondary_color' => '#2D875C',
        'accent_color' => '#AB710E',
    ]);
});

it('rejects colours that are not a # followed by six hex digits', function (string $color): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    $component = Livewire::test(ManageBrandingSettings::class)
        ->fillForm(['primary_color' => $color])
        ->call('save')
        ->assertHasFormErrors(['primary_color' => 'regex']);

    expect($component->errors()->first('data.primary_color'))->toBe(__('settings.branding.validation.hex'))
        ->and(app(BrandingSettings::class)->refresh()->primary_color)->toBe('#0E7C86');
})->with(['red', '#12345', '#GGGGGG', '#0E7C86FF', '0E7C86', 'rgb(14, 124, 134)']);

it('previews the contract scales and the text contrast of the default colours', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageBrandingSettings::class)
        ->assertSee(['#0E7C86', '#1F6F4A', '#C8892B'])
        ->assertSee(['#EFFAFC', '#00292D', '#F0FBF4', '#321E00'])
        ->assertSee(['4.94:1', '6.12:1', '5.26:1'])
        ->assertSee(__('settings.branding.preview.levels.aa'))
        ->assertDontSee(__('settings.branding.preview.levels.fail'))
        ->assertDontSee(__('settings.branding.preview.levels.aa_large'));
});

it('warns when the text on a colour falls below the AA contrast', function (string $field, string $color, string $tone): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageBrandingSettings::class)
        ->fillForm([$field => $color])
        ->assertSee(__('settings.branding.preview.levels.fail'))
        ->assertSee(__("settings.branding.preview.warnings.{$tone}", [
            'color' => __("settings.branding.fields.{$field}.label"),
        ]));
})->with([
    'white text on a light primary colour' => ['primary_color', '#FFFF00', 'white'],
    'dark text on a dark accent colour' => ['accent_color', '#1B2430', 'dark'],
]);

it('asks for a valid colour instead of previewing an invalid one', function (): void {
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageBrandingSettings::class)
        ->fillForm(['secondary_color' => 'green'])
        ->assertSee(__('settings.branding.preview.invalid'));
});

it('restores the default colours from the reset action', function (): void {
    $branding = app(BrandingSettings::class);
    $branding->fill(['primary_color' => '#123456', 'secondary_color' => '#654321', 'accent_color' => '#ABCDEF']);
    $branding->save();
    $this->actingAs(User::factory()->admin()->withTwoFactor()->create());

    Livewire::test(ManageBrandingSettings::class)
        ->callAction('resetToDefaults')
        ->assertNotified(__('settings.branding.notifications.reset'))
        ->assertSchemaStateSet([
            'primary_color' => '#0E7C86',
            'secondary_color' => '#1F6F4A',
            'accent_color' => '#C8892B',
        ]);

    expect(app(BrandingSettings::class)->refresh()->toArray())->toBe([
        'primary_color' => '#0E7C86',
        'secondary_color' => '#1F6F4A',
        'accent_color' => '#C8892B',
    ]);
});

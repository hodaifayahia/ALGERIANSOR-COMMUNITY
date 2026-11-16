<?php

use App\Settings\BrandingSettings;
use App\Support\Brand\BrandColors;
use App\Support\Brand\Palette;
use Filament\Support\Colors\Color;
use Illuminate\Support\Facades\Schema;

/*
 * App\Support\Brand\BrandColors: the brand colours in effect, for Filament and for the public site.
 */

function brandSaveColor(string $property, string $value): void
{
    $settings = app(BrandingSettings::class);
    $settings->{$property} = $value;
    $settings->save();
}

it('maps the brand scales to the colour names of the panels', function (): void {
    $colors = BrandColors::forFilament();

    expect(array_keys($colors))->toBe(['primary', 'gray', 'success', 'warning', 'danger', 'info', 'secondary', 'accent'])
        ->and($colors['danger'])->toBe(Color::Red)
        ->and($colors['info'])->toBe(Color::Sky);
});

it('gives Filament oklch() shades that convert back to the contract colours', function (string $filamentColor, string $scale): void {
    $shades = BrandColors::forFilament()[$filamentColor];

    expect(array_keys($shades))->toBe(Palette::STEPS);

    foreach ($shades as $step => $shade) {
        expect($shade)->toStartWith('oklch(')
            ->and(strtoupper(Color::convertToHex($shade)))->toBe(Palette::hex($scale, $step));
    }
})->with([
    'primary' => ['primary', 'primary'],
    'gray' => ['gray', 'gray'],
    'success is the palm green' => ['success', 'secondary'],
    'warning is the ochre' => ['warning', 'accent'],
    'secondary' => ['secondary', 'secondary'],
    'accent' => ['accent', 'accent'],
]);

it('uses the contract palette and overrides no token while the brand colours are the defaults', function (): void {
    expect(BrandColors::palettes())->toBe(Palette::DEFAULTS)
        ->and(BrandColors::cssVariables())->toBe('');
});

it('regenerates the scale of a colour chosen in the branding settings around that colour', function (string $property, string $scale, int $anchor, string $filamentColor): void {
    brandSaveColor($property, '#7A2E8C');

    $palettes = BrandColors::palettes();

    expect($palettes[$scale][$anchor])->toBe('#7A2E8C')
        ->and($palettes[$scale])->toHaveCount(11)
        ->and($palettes[$scale])->not->toBe(Palette::DEFAULTS[$scale])
        ->and(strtoupper(Color::convertToHex(BrandColors::forFilament()[$filamentColor][$anchor])))->toBe('#7A2E8C')
        ->and(BrandColors::cssVariables())->toStartWith(':root {')
        ->toContain("--color-{$scale}-50: {$palettes[$scale][50]};")
        ->toContain("--color-{$scale}-{$anchor}: #7A2E8C;");

    foreach (array_diff(BrandColors::CONFIGURABLE, [$scale]) as $untouched) {
        expect($palettes[$untouched])->toBe(Palette::DEFAULTS[$untouched])
            ->and(BrandColors::cssVariables())->not->toContain("--color-{$untouched}-");
    }
})->with([
    'primary at 600' => ['primary_color', 'primary', 600, 'primary'],
    'secondary at 700' => ['secondary_color', 'secondary', 700, 'success'],
    'accent at 500' => ['accent_color', 'accent', 500, 'warning'],
]);

it('accepts lowercase and three-digit colours from the settings', function (): void {
    brandSaveColor('primary_color', '#a3c');

    expect(BrandColors::palettes()['primary'][600])->toBe('#AA33CC');
});

it('keeps the contract scale when a stored colour is not a hex colour', function (): void {
    brandSaveColor('accent_color', 'ochre');

    expect(BrandColors::palettes())->toBe(Palette::DEFAULTS)
        ->and(BrandColors::cssVariables())->toBe('');
});

it('falls back to the contract palette when the settings cannot be read', function (): void {
    Schema::drop('settings');
    app()->forgetScopedInstances();

    expect(BrandColors::palettes())->toBe(Palette::DEFAULTS)
        ->and(strtoupper(Color::convertToHex(BrandColors::forFilament()['primary'][600])))->toBe('#0E7C86');
});

it('knows the anchor step of the configurable brand colours under their panel names', function (string $filamentColor, ?int $step): void {
    expect(BrandColors::anchorStepFor($filamentColor))->toBe($step);
})->with([
    'primary' => ['primary', 600],
    'secondary' => ['secondary', 700],
    'success' => ['success', 700],
    'accent' => ['accent', 500],
    'warning' => ['warning', 500],
    'gray' => ['gray', null],
    'danger' => ['danger', null],
    'info' => ['info', null],
]);

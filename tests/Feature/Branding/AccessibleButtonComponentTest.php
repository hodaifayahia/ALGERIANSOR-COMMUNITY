<?php

use App\Support\Brand\AccessibleButtonComponent;
use App\Support\Brand\BrandColors;
use App\Support\Brand\Contrast;
use App\Support\Brand\Oklch;
use Filament\Support\Facades\FilamentColor;
use Filament\Support\View\Components\BadgeComponent;
use Filament\Support\View\Components\ButtonComponent;

/*
 * App\Support\Brand\AccessibleButtonComponent: solid buttons keep WCAG AA text contrast with the brand palettes.
 * Filament encodes white text as shade 0.
 */

dataset('panel colours', ['primary', 'success', 'warning', 'danger', 'info', 'secondary', 'accent']);

/**
 * @param  array<int, string>  $palette
 */
function brandButtonShade(array $palette, int $shade): string
{
    return $shade === 0 ? '#FFFFFF' : $palette[$shade];
}

/**
 * The hex colour of $top drawn with $opacity over $bottom (both hex or oklch()), as the browser blends it.
 */
function brandBlendedColor(string $top, float $opacity, string $bottom): string
{
    $toSrgb = static fn (string $color): array => str_starts_with($color, 'oklch(')
        ? Oklch::fromCss($color)->toSrgb()
        : Oklch::fromHex($color)->toSrgb();

    $blended = array_map(
        static fn (float $over, float $under): float => $over * $opacity + $under * (1 - $opacity),
        $toSrgb($top),
        $toSrgb($bottom),
    );

    return Oklch::fromSrgb(...$blended)->toHex();
}

it('replaces the button component of Filament', function (): void {
    expect(app(ButtonComponent::class))->toBeInstanceOf(AccessibleButtonComponent::class)
        ->and(ButtonComponent::make())->toBeInstanceOf(AccessibleButtonComponent::class);
});

it('gives solid buttons at least 4.5:1 text contrast at rest and on hover, in light and dark mode', function (string $color): void {
    FilamentColor::register(BrandColors::forFilament());
    $palette = FilamentColor::getColor($color);

    $map = ButtonComponent::make()->getColorMap($palette);

    foreach ([['bg', 'text'], ['hover:bg', 'hover:text'], ['dark:bg', 'dark:text'], ['dark:hover:bg', 'dark:hover:text']] as [$background, $text]) {
        expect(Contrast::ratio(brandButtonShade($palette, $map[$background]), brandButtonShade($palette, $map[$text])))
            ->toBeGreaterThanOrEqual(4.5, "{$color} {$background}");
    }
})->with('panel colours');

it('keeps each brand colour on its own shade', function (string $color, int $background, int $text): void {
    FilamentColor::register(BrandColors::forFilament());

    $map = ButtonComponent::make()->getColorMap(FilamentColor::getColor($color));

    expect($map)->toMatchArray([
        'bg' => $background,
        'dark:bg' => $background,
        'text' => $text,
        'dark:text' => $text,
    ]);
})->with([
    'primary: white on teal 600' => ['primary', 600, 0],
    'success: white on palm green 700' => ['success', 700, 0],
    'warning: dark text on ochre 500' => ['warning', 500, 950],
    'danger: white on red 600' => ['danger', 600, 0],
    'info: white on sky 700' => ['info', 700, 0],
]);

it('leaves outlined buttons to Filament', function (): void {
    FilamentColor::register(BrandColors::forFilament());
    $palette = FilamentColor::getColor('primary');

    expect(ButtonComponent::make(isOutlined: true)->getColorMap($palette))
        ->toBe((new ButtonComponent(isOutlined: true))->getColorMap($palette));
});

it('leaves badges readable: at least 4.5:1 on their light tint and on their dark-mode tint', function (string $color): void {
    FilamentColor::register(BrandColors::forFilament());
    $palette = FilamentColor::getColor($color);
    $gray = FilamentColor::getColor('gray');

    $map = (new BadgeComponent)->getColorMap($palette);

    expect(Contrast::ratio($palette[50], brandButtonShade($palette, $map['text'])))->toBeGreaterThanOrEqual(4.5)
        ->and(Contrast::ratio(brandBlendedColor($palette[400], 0.1, $gray[900]), brandButtonShade($palette, $map['dark:text'])))->toBeGreaterThanOrEqual(4.5);
})->with('panel colours');

<?php

use App\Settings\GeneralSettings;
use App\Support\Brand\BrandAssets;
use Illuminate\Support\Facades\Schema;

/*
 * App\Support\Brand\BrandAssets and the bundled brand files (scripts/brand/generate-assets.php).
 */

/**
 * Alpha of a pixel on GD's scale: 0 is opaque, 127 fully transparent.
 */
function brandPixelAlpha(GdImage $image, int $x, int $y): int
{
    return imagecolorsforindex($image, (int) imagecolorat($image, $x, $y))['alpha'];
}

it('ships the logo as a transparent 600 pixel wide PNG and WebP', function (): void {
    $png = imagecreatefrompng(public_path(BrandAssets::LOGO_PNG));

    expect(getimagesize(public_path(BrandAssets::LOGO_PNG)))->toMatchArray([0 => 600, 1 => 466, 'mime' => 'image/png'])
        ->and(getimagesize(public_path(BrandAssets::LOGO_WEBP)))->toMatchArray([0 => 600, 1 => 466, 'mime' => 'image/webp'])
        ->and([BrandAssets::LOGO_WIDTH, BrandAssets::LOGO_HEIGHT])->toBe([600, 466])
        ->and(brandPixelAlpha($png, 0, 0))->toBe(127)
        ->and(brandPixelAlpha($png, 599, 0))->toBe(127)
        ->and(brandPixelAlpha($png, 0, 465))->toBe(127)
        ->and(brandPixelAlpha($png, 599, 465))->toBe(127);
});

it('ships the favicons and an opaque touch icon', function (): void {
    $touchIcon = imagecreatefrompng(public_path(BrandAssets::APPLE_TOUCH_ICON));

    expect((string) file_get_contents(public_path(BrandAssets::FAVICON_SVG)))->toStartWith('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">')
        ->and(getimagesize(public_path(BrandAssets::FAVICON_ICO)))->toMatchArray(['mime' => 'image/vnd.microsoft.icon'])
        ->and(getimagesize(public_path(BrandAssets::APPLE_TOUCH_ICON)))->toMatchArray([0 => 180, 1 => 180, 'mime' => 'image/png'])
        ->and(brandPixelAlpha($touchIcon, 0, 0))->toBe(0);
});

it('names the platform with the short name in the current language', function (): void {
    $settings = app(GeneralSettings::class);
    $settings->site_short_name = ['ar' => 'م.ج', 'fr' => 'RSA', 'en' => ''];
    $settings->save();

    app()->setLocale('fr');
    expect(BrandAssets::name())->toBe('RSA');

    app()->setLocale('en');
    expect(BrandAssets::name())->toBe('م.ج');
});

it('falls back to the bundled name and assets when the settings cannot be read', function (): void {
    Schema::drop('settings');
    app()->forgetScopedInstances();

    expect(BrandAssets::name())->toBe('ASR')
        ->and(BrandAssets::customLogoUrl())->toBeNull()
        ->and(BrandAssets::customDarkLogoUrl())->toBeNull()
        ->and(BrandAssets::hasCustomFavicon())->toBeFalse()
        ->and(BrandAssets::faviconUrl())->toBe(asset('favicon.svg'));
});

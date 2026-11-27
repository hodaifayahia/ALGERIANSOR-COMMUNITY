<?php

namespace App\Filament\Concerns;

use App\Filament\AvatarProviders\IllustratedAvatarProvider;
use App\Support\Brand\BrandAssets;
use App\Support\Brand\BrandColors;
use App\Support\Brand\Palette;
use Filament\Enums\ThemeMode;
use Filament\FontProviders\LocalFontProvider;
use Filament\Panel;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;

/**
 * Visual identity shared by the three panels, so that they and the public site look like one product:
 * brand name, logo, favicon, colours, theme, fonts, dark mode, avatars, layout and the brand render hooks
 * (language switcher in the user menu, partnership credit in the sidebar, icons in <head>).
 *
 * Everything that reads settings is a closure, evaluated when a page is rendered (in the request locale),
 * never while panels are configured, and falls back to the bundled brand when settings are unavailable.
 * Each panel provider calls applyAsrBranding() last.
 */
trait AppliesAsrBranding
{
    protected function applyAsrBranding(Panel $panel): Panel
    {
        $panel
            ->brandName(fn (): string => BrandAssets::name())
            ->brandLogo(fn (): View => view('filament.hooks.brand-logo', [
                'src' => BrandAssets::customLogoUrl(),
                'plate' => false,
                'name' => BrandAssets::name(),
            ]))
            // The bundled logo has brown and black parts: on dark backgrounds it sits on a light plate,
            // unless an administrator uploaded a logo made for dark backgrounds.
            ->darkModeBrandLogo(fn (): View => view('filament.hooks.brand-logo', [
                'src' => BrandAssets::customDarkLogoUrl() ?? BrandAssets::customLogoUrl(),
                'plate' => BrandAssets::customDarkLogoUrl() === null,
                'name' => BrandAssets::name(),
            ]))
            ->brandLogoHeight('2.5rem')
            ->favicon(fn (): string => BrandAssets::faviconUrl())
            ->colors(fn (): array => BrandColors::forFilament())
            ->viteTheme('resources/css/filament/theme.css')
            // The fonts are bundled in the theme CSS (@fontsource): the provider prints nothing and,
            // with a font family set explicitly, Filament preloads nothing either.
            ->font('Inter Variable', provider: LocalFontProvider::class)
            ->darkMode()
            ->defaultThemeMode(ThemeMode::System)
            ->defaultAvatarProvider(IllustratedAvatarProvider::class)
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(PanelsRenderHook::HEAD_START, fn (): View => view('filament.hooks.head', [
                'usesBundledFavicon' => ! BrandAssets::hasCustomFavicon(),
                'lightThemeColor' => '#FFFFFF',
                'darkThemeColor' => Palette::hex('ink', 900),
            ]))
            ->renderHook(PanelsRenderHook::USER_MENU_PROFILE_AFTER, fn (): View => view('filament.hooks.locale-switcher'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn (): View => view('filament.hooks.sidebar-credit'));

        // A panel provider may choose its own width (e.g. a narrower student hub) before calling this method.
        if ($panel->getMaxContentWidth() === null) {
            $panel->maxContentWidth(Width::ScreenTwoExtraLarge);
        }

        return $panel;
    }
}

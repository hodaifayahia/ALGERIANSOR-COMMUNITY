{{--
    Brand icons and browser theme colours of the panels (render hook panels::head.start, so the ICO comes
    before the SVG favicon that Filament prints: browsers that support SVG favicons pick the SVG).
    Data: $usesBundledFavicon (bool), $lightThemeColor, $darkThemeColor (hex).
--}}
@if ($usesBundledFavicon)
    <link rel="icon" href="{{ asset(\App\Support\Brand\BrandAssets::FAVICON_ICO) }}" sizes="32x32" />
@endif
<link rel="apple-touch-icon" href="{{ asset(\App\Support\Brand\BrandAssets::APPLE_TOUCH_ICON) }}" />
<meta name="theme-color" content="{{ $lightThemeColor }}" media="(prefers-color-scheme: light)" />
<meta name="theme-color" content="{{ $darkThemeColor }}" media="(prefers-color-scheme: dark)" />

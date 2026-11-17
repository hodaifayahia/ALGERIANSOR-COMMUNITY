{{--
    Inertia root view of the public site and the account pages (B2).
    `lang` / `dir` follow the locale chosen by SetLocale (the Vue app keeps them in sync on later visits).
    The inline script applies the saved colour scheme before the first paint, using the same storage key and values
    as the Filament panels (localStorage "filament:theme:mode" = light | dark | system; "theme" is read as a fallback).
    The browser theme colour is the primary brand colour in effect (BrandingSettings).
    <body> sets no font family: it inherits the one of <html>, which app.css switches to --font-arabic for lang="ar".
--}}
@php
    $locale = \App\Enums\Locale::tryFrom(app()->getLocale()) ?? \App\Enums\Locale::default();
    $brandPrimary = \App\Support\Brand\BrandColors::palettes()['primary'][\App\Support\Brand\Palette::ANCHORS['primary']];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $locale->direction() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="color-scheme" content="light dark">
        <meta name="theme-color" content="{{ $brandPrimary }}">
        {{-- Android app bridge (Phase 10 contract §6.2): inert in a browser; the metas exist only for signed-in members. --}}
        @auth
            <meta name="asr-native-devices" content="{{ route('native.devices.store') }}">
            <meta name="asr-native-user" content="{{ auth()->user()->uuid }}">
        @endauth
        <script src="{{ asset('js/asr-native.js') }}" defer></script>

        <script>
            (function () {
                try {
                    var storage = window.localStorage;
                    var theme = storage.getItem('filament:theme:mode') || storage.getItem('theme') || 'system';
                    var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    document.documentElement.classList.toggle('dark', theme === 'dark' || (theme === 'system' && prefersDark));
                } catch (error) {}
            })();
        </script>

        {{-- Same icons as the panels (B1): an uploaded favicon replaces the bundled ICO + SVG mark. --}}
        @if (\App\Support\Brand\BrandAssets::hasCustomFavicon())
            <link rel="icon" href="{{ \App\Support\Brand\BrandAssets::faviconUrl() }}">
        @else
            <link rel="icon" href="{{ asset(\App\Support\Brand\BrandAssets::FAVICON_ICO) }}" sizes="32x32">
            <link rel="icon" href="{{ asset(\App\Support\Brand\BrandAssets::FAVICON_SVG) }}" type="image/svg+xml">
        @endif
        <link rel="apple-touch-icon" href="{{ asset(\App\Support\Brand\BrandAssets::APPLE_TOUCH_ICON) }}">

        {{--
            Font preloads (Phase 3 contract §10.6, T1): the above-the-fold Arabic subsets of IBM Plex Sans Arabic
            (regular text and bold headings), on Arabic pages only, from a production build only (the files must be in
            the Vite manifest). Nothing else is preloaded here.
        --}}
        @if ($locale === \App\Enums\Locale::Ar && file_exists(public_path('build/manifest.json')) && ! file_exists(public_path('hot')))
            @foreach (['node_modules/@fontsource/ibm-plex-sans-arabic/files/ibm-plex-sans-arabic-arabic-400-normal.woff2', 'node_modules/@fontsource/ibm-plex-sans-arabic/files/ibm-plex-sans-arabic-arabic-700-normal.woff2'] as $fontFile)
                @php
                    try {
                        $fontUrl = \Illuminate\Support\Facades\Vite::asset($fontFile);
                    } catch (\Throwable) {
                        $fontUrl = null;
                    }
                @endphp
                @if (filled($fontUrl))
                    <link rel="preload" href="{{ $fontUrl }}" as="font" type="font/woff2" crossorigin>
                @endif
            @endforeach
        @endif

        {{-- Without a build or a running dev server the page still renders (server-rendered markup, no assets). --}}
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @endif

        {{-- Brand colours chosen in the settings (BrandingSettings) override the bundled tokens; empty by default. --}}
        @if (filled($brandCss = \App\Support\Brand\BrandColors::cssVariables()))
            <style>{!! $brandCss !!}</style>
        @endif
        @inertiaHead
        {{--
            Fallback title (site name), only when server-side rendering gave no head (SSR off or down) or a head without
            a title. The SSR head carries the per-page `<title inertia>` of the current locale; a second, earlier one would
            be the document title for crawlers and link previews that do not run JavaScript.
        --}}
        @if (empty($__inertiaSsrResponse) || ! str_contains($__inertiaSsrResponse->head, '<title'))
            <title inertia>{{ \App\Settings\GeneralSettings::translatedOrDefault('site_name') }}</title>
        @endif
    </head>
    <body class="min-h-screen bg-sand-50 text-ink-900 antialiased dark:bg-ink-950 dark:text-sand-50">
        @inertia
    </body>
</html>

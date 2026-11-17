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
{{-- Android app bridge (Phase 10 contract §6.2): inert in a browser; the metas exist only for signed-in members. --}}
@auth
    <meta name="asr-native-devices" content="{{ route('native.devices.store') }}" />
    <meta name="asr-native-user" content="{{ auth()->user()->uuid }}" />
@endauth
<script src="{{ asset('js/asr-native.js') }}" defer></script>

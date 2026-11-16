{{--
    Brand logo: the ALGERIANSOR COMMUNITY emblem (transparent PNG/WebP made by scripts/brand/generate-assets.php),
    or the logo uploaded in the general settings ($src).
    - plate: sets the logo on a light rounded plate for dark backgrounds, where its brown and black parts are not legible.
    - name: a wordmark next to the logo, such as the platform's short name.
    The logo takes the height of its container: give the parent (or this element) a height.
--}}
@props([
    'src' => null,
    'plate' => false,
    'name' => null,
])

@php
    use App\Support\Brand\BrandAssets;

    $alt = filled($src)
        ? __('branding.logo.alt_custom', ['name' => BrandAssets::fullName()])
        : __('branding.logo.alt');
@endphp

<span {{ $attributes->class(['asr-logo inline-flex h-full max-w-full items-center gap-2.5']) }}>
    <span
        @class([
            'asr-logo-image flex h-full shrink-0 items-center',
            'asr-logo-plate rounded-lg bg-white px-1.5 py-1 shadow-xs ring-1 ring-gray-950/5' => $plate,
        ])
    >
        @if (filled($src))
            <img src="{{ $src }}" alt="{{ $alt }}" class="h-full w-auto max-w-none" decoding="async" />
        @else
            <picture class="contents">
                <source srcset="{{ asset(BrandAssets::LOGO_WEBP) }}" type="image/webp" />
                <img
                    src="{{ asset(BrandAssets::LOGO_PNG) }}"
                    alt="{{ $alt }}"
                    width="{{ BrandAssets::LOGO_WIDTH }}"
                    height="{{ BrandAssets::LOGO_HEIGHT }}"
                    class="h-full w-auto max-w-none"
                    decoding="async"
                />
            </picture>
        @endif
    </span>

    @if (filled($name))
        <span class="asr-logo-name truncate text-lg leading-none font-bold tracking-tight">{{ $name }}</span>
    @endif
</span>

{{--
    Square brand mark: the brown "A" and the green "C" arc of the ALGERIANSOR COMMUNITY logo on a white
    rounded plate. Same drawing as public/favicon.svg (scripts/brand/generate-assets.php): keep the shapes identical.
    Pass :decorative="true" when text next to it already names the brand.
--}}
@props([
    'decorative' => false,
])

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 64 64"
    @if ($decorative)
        aria-hidden="true"
        focusable="false"
    @else
        role="img"
        aria-label="{{ __('branding.mark.label') }}"
    @endif
    {{ $attributes->class(['asr-mark shrink-0']) }}
>
    @unless ($decorative)
        <title>{{ __('branding.mark.label') }}</title>
    @endunless

    <rect width="64" height="64" rx="14" fill="#FFFFFF"/>
    <g fill="none" stroke-width="8">
        <path stroke="#17B20D" d="M29.52 35.68A13 13 0 0 1 54.28 29.51"/>
        <path stroke="#621704" d="M9 58 24 17 31.24 41.5A13 13 0 0 0 54.28 40.49"/>
    </g>
    <path fill="#621704" d="M20.24 15.63 24.4 4.26 27.84 15.87Z"/>
</svg>

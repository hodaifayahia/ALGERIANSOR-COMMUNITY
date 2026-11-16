{{--
    ASR progress ring: an accessible circular progress indicator (role="progressbar").
    The ring starts at the top and fills clockwise (counter-clockwise in right-to-left layouts).

    <x-asr.progress-ring :value="67" :label="__('…')" :caption="__('…')" />

    size: diameter in pixels (default 112); stroke: ring width in pixels (default 10).

    A circle's stroke starts at 3 o'clock and runs clockwise. The <g> turns it to 12 o'clock inside the SVG, and
    right-to-left layouts only mirror the SVG (rtl:-scale-x-100): the start stays at the top, the direction flips.
    Never turn it with a CSS rotate utility: the separate `rotate` and `scale` properties mirror first and rotate
    second, which would move the start to 6 o'clock in right-to-left layouts.
--}}
@props([
    'value' => 0,
    'label' => null,
    'caption' => null,
    'size' => 112,
    'stroke' => 10,
])

@php
    $value = max(0, min(100, (int) round((float) $value)));
    $size = max(48, (int) $size);
    $stroke = max(2, min((int) $stroke, intdiv($size, 4)));
    $radius = ($size - $stroke) / 2;
    $circumference = 2 * M_PI * $radius;
    $offset = $circumference * (1 - $value / 100);
    $center = $size / 2;
@endphp

<div
    role="progressbar"
    aria-valuemin="0"
    aria-valuemax="100"
    aria-valuenow="{{ $value }}"
    aria-valuetext="{{ $value }}%"
    @if (filled($label)) aria-label="{{ $label }}" @endif
    {{ $attributes->class(['asr-progress-ring relative inline-flex shrink-0 items-center justify-center']) }}
    style="width: {{ $size }}px; height: {{ $size }}px;"
>
    <svg
        viewBox="0 0 {{ $size }} {{ $size }}"
        fill="none"
        xmlns="http://www.w3.org/2000/svg"
        aria-hidden="true"
        focusable="false"
        class="size-full rtl:-scale-x-100"
    >
        <g transform="rotate(-90 {{ $center }} {{ $center }})">
            <circle
                cx="{{ $center }}"
                cy="{{ $center }}"
                r="{{ $radius }}"
                stroke-width="{{ $stroke }}"
                class="stroke-gray-200 dark:stroke-white/10"
            />
            <circle
                cx="{{ $center }}"
                cy="{{ $center }}"
                r="{{ $radius }}"
                stroke-width="{{ $stroke }}"
                stroke-linecap="round"
                stroke-dasharray="{{ round($circumference, 3) }}"
                stroke-dashoffset="{{ round($offset, 3) }}"
                @class([
                    'transition-[stroke-dashoffset] duration-700 ease-out motion-reduce:transition-none',
                    'stroke-secondary-600 dark:stroke-secondary-400' => $value === 100,
                    'stroke-primary-600 dark:stroke-primary-400' => $value < 100,
                ])
            />
        </g>
    </svg>

    <span class="absolute inset-0 flex flex-col items-center justify-center text-center" aria-hidden="true">
        <span class="text-2xl font-bold tabular-nums text-gray-950 dark:text-white" dir="ltr">{{ $value }}%</span>

        @if (filled($caption))
            <span class="max-w-[70%] text-[0.7rem] leading-tight text-gray-600 dark:text-gray-400">{{ $caption }}</span>
        @endif
    </span>
</div>

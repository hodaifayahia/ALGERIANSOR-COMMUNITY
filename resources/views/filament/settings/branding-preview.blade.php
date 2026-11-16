{{--
    Live preview of App\Filament\Admin\Pages\Settings\ManageBrandingSettings (schema View component).
    For each brand colour: the 50–950 scale the theme derives (App\Support\Brand), with the chosen colour
    outlined at its anchor shade, and the exact WCAG contrast of the text the theme writes on that colour
    (sample button + badge).

    $palettes: list<array{key: string, label: string, hex: ?string, anchor: int, shades: array<int, string>,
    tone: string, textColor: string, ratio: ?string, level: ?string}> (ManageBrandingSettings::previewPalettes()).
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $levelColors = [
        'aaa' => 'success',
        'aa' => 'success',
        'aa_large' => 'warning',
        'fail' => 'danger',
    ];

    $levelIcons = [
        'aaa' => Heroicon::OutlinedCheckCircle,
        'aa' => Heroicon::OutlinedCheckCircle,
        'aa_large' => Heroicon::OutlinedExclamationTriangle,
        'fail' => Heroicon::OutlinedXCircle,
    ];
@endphp

<div class="grid gap-4">
    @foreach ($palettes as $palette)
        <section
            aria-labelledby="branding-preview-{{ $palette['key'] }}"
            class="rounded-xl border border-gray-200 p-4 dark:border-white/10"
        >
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h3
                    id="branding-preview-{{ $palette['key'] }}"
                    class="text-sm font-semibold text-gray-950 dark:text-white"
                >
                    {{ $palette['label'] }}
                </h3>

                @if ($palette['hex'] !== null)
                    <span dir="ltr" class="font-mono text-xs text-gray-600 dark:text-gray-300">
                        {{ $palette['hex'] }}
                    </span>
                @endif
            </div>

            @if ($palette['hex'] === null)
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">
                    {{ __('settings.branding.preview.invalid') }}
                </p>
            @else
                <ol
                    class="mt-3 grid grid-cols-11 gap-1"
                    aria-label="{{ __('settings.branding.preview.scale', ['color' => $palette['label']]) }}"
                >
                    @foreach ($palette['shades'] as $shade => $shadeHex)
                        <li class="flex min-w-0 flex-col items-center gap-1">
                            <span
                                aria-hidden="true"
                                title="{{ $shade }} · {{ $shadeHex }}"
                                style="background-color: {{ $shadeHex }}"
                                @class([
                                    'block h-8 w-full rounded-md ring-1 ring-black/10 ring-inset dark:ring-white/15',
                                    'outline-2 outline-offset-2 outline-gray-950 dark:outline-white' => $shade === $palette['anchor'],
                                ])
                            ></span>
                            <span class="text-[0.625rem] tabular-nums text-gray-600 sm:text-xs dark:text-gray-300">
                                {{ $shade }}
                            </span>
                            <span class="sr-only">
                                {{ $shadeHex }}@if ($shade === $palette['anchor']), {{ __('settings.branding.preview.anchor') }}@endif
                            </span>
                        </li>
                    @endforeach
                </ol>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <span
                        class="inline-flex items-center rounded-lg px-3 py-1.5 text-sm font-semibold"
                        style="background-color: {{ $palette['hex'] }}; color: {{ $palette['textColor'] }}"
                    >
                        {{ __('settings.branding.preview.sample') }}
                    </span>

                    <span class="text-sm text-gray-700 dark:text-gray-200">
                        {{ __('settings.branding.preview.contrast', [
                            'text' => __('settings.branding.preview.text.'.$palette['tone']),
                            'shade' => $palette['anchor'],
                        ]) }}
                        <span dir="ltr" class="font-semibold tabular-nums">{{ $palette['ratio'] }}:1</span>
                    </span>

                    <x-filament::badge
                        :color="$levelColors[$palette['level']] ?? 'gray'"
                        :icon="$levelIcons[$palette['level']] ?? null"
                    >
                        {{ __('settings.branding.preview.levels.'.$palette['level']) }}
                    </x-filament::badge>
                </div>

                @if (in_array($palette['level'], ['aa_large', 'fail'], true))
                    <p class="mt-3 text-sm text-gray-700 dark:text-gray-200" role="status">
                        {{ __('settings.branding.preview.warnings.'.$palette['tone'], ['color' => $palette['label']]) }}
                    </p>
                @endif
            @endif
        </section>
    @endforeach
</div>

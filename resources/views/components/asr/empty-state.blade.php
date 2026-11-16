{{--
    ASR empty state: an inline SVG illustration (zellige-inspired star, sand halo) with an icon in the
    middle, a heading, a short description and an optional badge and call to action (default slot).

    <x-asr.empty-state :icon="Heroicon::OutlinedCalendarDays" :heading="…" :description="…" :badge="…" color="accent" />

    color: primary (default), secondary, accent. heading-tag: h2, h3 (default) or h4.
--}}
@props([
    'heading',
    'description' => null,
    'icon' => null,
    'badge' => null,
    'color' => 'primary',
    'headingTag' => 'h3',
])

@php
    use Filament\Support\Enums\IconSize;

    [$haloClasses, $starClasses, $iconClasses] = match ($color) {
        'secondary' => [
            'fill-secondary-50 dark:fill-secondary-400/10',
            'stroke-secondary-300 dark:stroke-secondary-400/40',
            'text-secondary-700 dark:text-secondary-300',
        ],
        'accent' => [
            'fill-accent-50 dark:fill-accent-400/10',
            'stroke-accent-300 dark:stroke-accent-400/40',
            'text-accent-800 dark:text-accent-300',
        ],
        default => [
            'fill-primary-50 dark:fill-primary-400/10',
            'stroke-primary-300 dark:stroke-primary-400/40',
            'text-primary-700 dark:text-primary-300',
        ],
    };

    $headingTag = in_array($headingTag, ['h2', 'h3', 'h4'], true) ? $headingTag : 'h3';
@endphp

<div
    {{
        $attributes->class([
            'asr-empty-state flex h-full flex-col items-center gap-3 rounded-card border border-dashed border-gray-300 bg-white/60 p-5 text-center sm:p-6 dark:border-white/15 dark:bg-white/[0.03]',
        ])
    }}
>
    <div class="relative" aria-hidden="true">
        <svg viewBox="0 0 160 120" fill="none" xmlns="http://www.w3.org/2000/svg" focusable="false" class="h-24 w-auto">
            <circle cx="80" cy="60" r="50" class="{{ $haloClasses }}" />
            <rect x="52" y="32" width="56" height="56" rx="6" stroke-width="1.5" stroke-dasharray="4 5" class="{{ $starClasses }}" />
            <rect x="52" y="32" width="56" height="56" rx="6" stroke-width="1.5" stroke-dasharray="4 5" transform="rotate(45 80 60)" class="{{ $starClasses }}" />
            <circle cx="24" cy="30" r="4" class="fill-accent-300 dark:fill-accent-400/60" />
            <circle cx="138" cy="88" r="5" class="fill-secondary-300 dark:fill-secondary-400/60" />
            <circle cx="136" cy="24" r="3" class="fill-primary-300 dark:fill-primary-400/60" />
            <path d="M18 92 l4 -6 l4 6 l-4 6 z" class="fill-primary-200 dark:fill-primary-400/40" />
        </svg>

        @if (filled($icon))
            <span class="absolute inset-0 flex items-center justify-center">
                <span class="flex size-12 items-center justify-center rounded-2xl bg-white shadow-soft ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 {{ $iconClasses }}">
                    <x-filament::icon :icon="$icon" :size="IconSize::Large" />
                </span>
            </span>
        @endif
    </div>

    @if (filled($badge))
        <span class="inline-flex items-center rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-semibold text-accent-900 dark:bg-accent-400/15 dark:text-accent-200">
            {{ $badge }}
        </span>
    @endif

    <{{ $headingTag }} class="text-sm font-semibold text-gray-950 dark:text-white">
        {{ $heading }}
    </{{ $headingTag }}>

    @if (filled($description))
        <p class="max-w-xs text-xs leading-relaxed text-gray-600 dark:text-gray-400">
            {{ $description }}
        </p>
    @endif

    @if (! \Filament\Support\is_slot_empty($slot))
        <div class="mt-1">
            {{ $slot }}
        </div>
    @endif
</div>

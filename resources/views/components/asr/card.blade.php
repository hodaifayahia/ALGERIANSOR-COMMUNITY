{{--
    ASR card: a rounded surface with an optional icon, heading, description, header actions and footer.

    <x-asr.card :heading="…" :description="…" :icon="Heroicon::OutlinedHeart" icon-color="secondary">
        …
        <x-slot name="actions">…</x-slot>
        <x-slot name="footer">…</x-slot>
    </x-asr.card>

    icon-color: primary (default), secondary, accent, danger, gray. tone: default or danger (red outline).
--}}
@props([
    'as' => 'section',
    'heading' => null,
    'headingTag' => 'h2',
    'description' => null,
    'icon' => null,
    'iconColor' => 'primary',
    'tone' => 'default',
])

@php
    $iconTileClasses = match ($iconColor) {
        'secondary' => 'bg-secondary-50 text-secondary-700 dark:bg-secondary-500/15 dark:text-secondary-300',
        'accent' => 'bg-accent-50 text-accent-800 dark:bg-accent-400/15 dark:text-accent-300',
        'danger' => 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300',
        'gray' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-200',
        default => 'bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300',
    };

    $headingId = filled($heading)
        ? ($attributes->get('id') ? $attributes->get('id').'-heading' : 'asr-card-'.substr(md5((string) $heading), 0, 10))
        : null;

    $headingTag = in_array($headingTag, ['h2', 'h3', 'h4'], true) ? $headingTag : 'h2';
    $hasHeader = filled($heading) || filled($icon) || isset($actions);
@endphp

<{{ $as }}
    @if ($headingId && in_array($as, ['section', 'article', 'aside'], true)) aria-labelledby="{{ $headingId }}" @endif
    {{
        $attributes->class([
            'asr-card flex flex-col gap-4 rounded-card border bg-white p-4 shadow-soft sm:p-6 dark:bg-gray-900',
            'border-gray-200/80 dark:border-white/10' => $tone !== 'danger',
            'border-red-200 dark:border-red-500/30' => $tone === 'danger',
        ])
    }}
>
    @if ($hasHeader)
        <header class="flex items-start gap-3">
            @if (filled($icon))
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl {{ $iconTileClasses }}" aria-hidden="true">
                    <x-filament::icon :icon="$icon" />
                </span>
            @endif

            <div class="flex min-w-0 flex-1 flex-col gap-1">
                @if (filled($heading))
                    <{{ $headingTag }} id="{{ $headingId }}" class="text-base font-semibold text-gray-950 dark:text-white">
                        {{ $heading }}
                    </{{ $headingTag }}>
                @endif

                @if (filled($description))
                    <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-400">
                        {{ $description }}
                    </p>
                @endif
            </div>

            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">
                    {{ $actions }}
                </div>
            @endisset
        </header>
    @endif

    {{ $slot }}

    @isset($footer)
        <footer class="flex flex-wrap items-center gap-3 border-t border-gray-100 pt-4 dark:border-white/5">
            {{ $footer }}
        </footer>
    @endisset
</{{ $as }}>

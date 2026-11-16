{{--
    ASR checklist: a list of steps that are done or still to do, each with an optional link.

    <x-asr.checklist :items="[
        ['label' => '…', 'description' => '…', 'done' => true, 'optional' => false, 'url' => null, 'action' => null],
    ]" />

    Screen readers hear the state of every step ("done" / "to do"), not only the check mark.
--}}
@props([
    'items' => [],
    'doneLabel' => __('dashboard.checklist.status.done'),
    'pendingLabel' => __('dashboard.checklist.status.pending'),
    'optionalLabel' => __('dashboard.checklist.status.optional'),
])

@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
@endphp

<ul role="list" {{ $attributes->class(['asr-checklist flex flex-col gap-2']) }}>
    @foreach ($items as $item)
        @php
            $isDone = (bool) ($item['done'] ?? false);
            $isOptional = (bool) ($item['optional'] ?? false);
        @endphp

        <li
            @class([
                'flex items-start gap-3 rounded-xl p-3 ring-1',
                'bg-secondary-50/60 ring-secondary-600/10 dark:bg-secondary-500/5 dark:ring-secondary-400/15' => $isDone,
                'bg-white ring-gray-950/5 dark:bg-white/5 dark:ring-white/10' => ! $isDone,
            ])
        >
            <span
                @class([
                    'mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full',
                    'bg-secondary-600 text-white dark:bg-secondary-500' => $isDone,
                    'border-2 border-dashed border-gray-300 text-transparent dark:border-white/25' => ! $isDone,
                ])
                aria-hidden="true"
            >
                @if ($isDone)
                    <x-filament::icon :icon="Heroicon::Check" :size="IconSize::Small" />
                @endif
            </span>

            <div class="flex min-w-0 flex-1 flex-col gap-0.5">
                <p class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-medium text-gray-950 dark:text-white">
                    <span>{{ $item['label'] }}</span>
                    <span class="sr-only">({{ $isDone ? $doneLabel : $pendingLabel }})</span>

                    @if ($isOptional)
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[0.7rem] font-medium text-gray-700 dark:bg-white/10 dark:text-gray-300">
                            {{ $optionalLabel }}
                        </span>
                    @endif
                </p>

                @if (filled($item['description'] ?? null))
                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        {{ $item['description'] }}
                    </p>
                @endif
            </div>

            @if (! $isDone && filled($item['url'] ?? null))
                <a
                    href="{{ $item['url'] }}"
                    class="inline-flex shrink-0 items-center gap-1 self-center rounded-lg px-2 py-1 text-xs font-semibold text-primary-700 hover:bg-primary-50 hover:text-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-300 dark:hover:bg-primary-400/10 dark:hover:text-primary-200"
                >
                    {{ $item['action'] ?? $item['label'] }}
                    <x-filament::icon :icon="Heroicon::ArrowRight" :size="IconSize::Small" class="rtl:-scale-x-100" />
                </a>
            @endif
        </li>
    @endforeach
</ul>

{{--
    ASR next steps: a heading and a grid of link cards ("what's next").

    <x-asr.next-steps :heading="…" :description="…" :steps="[
        ['icon' => Heroicon::OutlinedShieldCheck, 'title' => '…', 'description' => '…', 'cta' => '…', 'url' => '…'],
    ]" />
--}}
@props([
    'heading',
    'description' => null,
    'steps' => [],
])

@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;

    $headingId = 'asr-next-steps-'.substr(md5((string) $heading), 0, 10);
@endphp

<section aria-labelledby="{{ $headingId }}" {{ $attributes->class(['asr-next-steps flex flex-col gap-4']) }}>
    <div class="flex flex-col gap-1">
        <h2 id="{{ $headingId }}" class="text-base font-semibold text-gray-950 dark:text-white">
            {{ $heading }}
        </h2>

        @if (filled($description))
            <p class="text-sm text-gray-600 dark:text-gray-400">
                {{ $description }}
            </p>
        @endif
    </div>

    <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($steps as $step)
            <li class="flex">
                <a
                    href="{{ $step['url'] }}"
                    class="group flex w-full flex-col gap-3 rounded-card border border-gray-200/80 bg-white p-4 shadow-soft transition hover:-translate-y-0.5 hover:border-primary-600/30 hover:shadow-card focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-gray-900 dark:hover:border-primary-400/40"
                >
                    <span
                        class="flex size-10 items-center justify-center rounded-xl bg-primary-50 text-primary-700 transition group-hover:bg-primary-600 group-hover:text-white dark:bg-primary-400/10 dark:text-primary-300 dark:group-hover:bg-primary-500 dark:group-hover:text-white"
                        aria-hidden="true"
                    >
                        <x-filament::icon :icon="$step['icon']" />
                    </span>

                    <span class="text-sm font-semibold text-gray-950 dark:text-white">
                        {{ $step['title'] }}
                    </span>

                    <span class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        {{ $step['description'] }}
                    </span>

                    <span class="mt-auto inline-flex items-center gap-1 pt-1 text-xs font-semibold text-primary-700 dark:text-primary-300">
                        {{ $step['cta'] }}
                        <x-filament::icon :icon="Heroicon::ArrowRight" :size="IconSize::Small" class="transition group-hover:translate-x-0.5 rtl:-scale-x-100 rtl:group-hover:-translate-x-0.5 motion-reduce:transition-none" />
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
</section>

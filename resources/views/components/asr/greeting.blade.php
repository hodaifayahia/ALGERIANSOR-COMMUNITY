{{--
    ASR greeting: the hero of the member hubs. Time-of-day greeting in the member's language (app
    timezone), profile photo or illustrated avatar, optional eyebrow and subtitle, chips (default slot) and an
    aside (named slot), on a soft zellige background. It renders the page's <h1>.

    <x-asr.greeting :user="$member" :eyebrow="…" :subtitle="…">
        …chips…
        <x-slot name="aside">…</x-slot>
    </x-asr.greeting>
--}}
@props([
    'user',
    'eyebrow' => null,
    'subtitle' => null,
])

@php
    $hour = (int) now()->format('G');

    $period = match (true) {
        $hour >= 5 && $hour < 12 => 'morning',
        $hour >= 12 && $hour < 18 => 'afternoon',
        default => 'evening',
    };

    $avatarUrl = $user->getFilamentAvatarUrl() ?? \App\Support\Brand\IllustratedAvatars::urlFor($user);
@endphp

<section
    aria-labelledby="asr-greeting-heading"
    {{ $attributes->class(['asr-greeting relative overflow-hidden rounded-card border border-gray-200/80 bg-white shadow-card dark:border-white/10 dark:bg-gray-900']) }}
>
    <div class="pointer-events-none absolute inset-0 bg-zellige opacity-70" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -end-20 -top-24 size-72 rounded-full bg-primary-400/15 blur-3xl dark:bg-primary-400/10" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-28 -start-16 size-64 rounded-full bg-accent-300/20 blur-3xl dark:bg-accent-400/10" aria-hidden="true"></div>

    <div class="relative flex flex-col gap-5 p-5 sm:p-6 md:flex-row md:items-center">
        <div class="flex min-w-0 flex-1 items-start gap-4 sm:items-center">
            @if (filled($avatarUrl))
                <img
                    src="{{ $avatarUrl }}"
                    alt=""
                    width="64"
                    height="64"
                    class="size-14 shrink-0 rounded-full bg-primary-50 object-cover shadow-sm ring-4 ring-white sm:size-16 dark:bg-white/5 dark:ring-gray-900"
                />
            @else
                <span
                    class="flex size-14 shrink-0 items-center justify-center rounded-full bg-primary-600 text-lg font-semibold text-white shadow-sm ring-4 ring-white sm:size-16 sm:text-xl dark:ring-gray-900"
                    aria-hidden="true"
                >
                    {{ $user->initials }}
                </span>
            @endif

            <div class="flex min-w-0 flex-col gap-1">
                @if (filled($eyebrow))
                    <p class="text-xs font-semibold text-primary-700 dark:text-primary-300">
                        {{ $eyebrow }}
                    </p>
                @endif

                <h1 id="asr-greeting-heading" class="text-xl font-bold leading-snug text-gray-950 sm:text-2xl dark:text-white">
                    {{ __("dashboard.greeting.{$period}", ['name' => $user->display_name]) }}
                </h1>

                @if (filled($subtitle))
                    <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ $subtitle }}
                    </p>
                @endif

                @if (! \Filament\Support\is_slot_empty($slot))
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        {{ $slot }}
                    </div>
                @endif
            </div>
        </div>

        @isset($aside)
            <div class="flex shrink-0 justify-center md:justify-end">
                {{ $aside }}
            </div>
        @endisset
    </div>
</section>

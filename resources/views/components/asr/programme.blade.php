{{--
    ASR programme card (anchor #programme): the promise of the programme and its three pillars.
    Used by the member hubs and by the "discover the programme" first action of the onboarding.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $pillars = [
        'learn' => Heroicon::OutlinedAcademicCap,
        'act' => Heroicon::OutlinedHandRaised,
        'prove' => Heroicon::OutlinedCheckBadge,
    ];
@endphp

<section
    id="programme"
    aria-labelledby="asr-programme-heading"
    {{ $attributes->class(['asr-programme relative scroll-mt-24 overflow-hidden rounded-card bg-primary-800 text-white shadow-card dark:bg-primary-900 dark:ring-1 dark:ring-white/10']) }}
>
    <svg class="pointer-events-none absolute -end-10 -top-10 size-56 text-white/10" viewBox="0 0 100 100" fill="none" aria-hidden="true" focusable="false">
        <rect x="22" y="22" width="56" height="56" stroke="currentColor" stroke-width="1.5" />
        <rect x="22" y="22" width="56" height="56" stroke="currentColor" stroke-width="1.5" transform="rotate(45 50 50)" />
        <circle cx="50" cy="50" r="12" stroke="currentColor" stroke-width="1.5" />
    </svg>

    <div class="relative flex flex-col gap-6 p-5 sm:p-8">
        <div class="flex max-w-2xl flex-col gap-2">
            <p class="text-xs font-semibold text-primary-100">
                {{ __('asr.program') }}
            </p>

            <h2 id="asr-programme-heading" class="font-display text-2xl leading-snug text-white sm:text-3xl">
                {{ __('asr.tagline') }}
            </h2>

            <p class="text-sm leading-relaxed text-primary-50">
                {{ __('dashboard.programme.description') }}
            </p>
        </div>

        <ul role="list" class="grid gap-3 md:grid-cols-3">
            @foreach ($pillars as $pillar => $icon)
                <li class="flex items-start gap-3 rounded-xl bg-white/10 p-4 ring-1 ring-white/15">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-white text-primary-800" aria-hidden="true">
                        <x-filament::icon :icon="$icon" />
                    </span>

                    <span class="flex min-w-0 flex-col gap-1">
                        <span class="text-sm font-semibold text-white">{{ __("dashboard.programme.pillars.{$pillar}.title") }}</span>
                        <span class="text-xs leading-relaxed text-primary-50">{{ __("dashboard.programme.pillars.{$pillar}.description") }}</span>
                    </span>
                </li>
            @endforeach
        </ul>

        <p class="text-xs text-primary-100">
            {{ __('asr.partnership') }}
        </p>
    </div>
</section>

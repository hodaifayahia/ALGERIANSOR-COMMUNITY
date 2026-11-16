{{--
    Onboarding step 3: community spaces open in a later release, so this step explains honestly what is
    coming and shows that the suggestions will follow the interests picked in step 2.
    Data: $selectedCauses (list of {label, color}), $isTeacher (bool).
--}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
@endphp

<div class="flex flex-col gap-6">
    <div class="flex flex-col-reverse items-center gap-6 md:flex-row md:items-center">
        <div class="flex min-w-0 flex-1 flex-col gap-2">
            <span
                class="inline-flex w-fit items-center gap-1.5 rounded-full bg-accent-100 px-3 py-1 text-xs font-semibold text-accent-900 dark:bg-accent-400/15 dark:text-accent-200"
            >
                <x-filament::icon :icon="Heroicon::OutlinedClock" :size="IconSize::Small" />
                {{ __('onboarding.steps.spaces.badge') }}
            </span>

            <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                {{ __('onboarding.steps.spaces.heading') }}
            </h2>

            <p class="max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                {{ __('onboarding.steps.spaces.text') }}
            </p>
        </div>

        <svg
            viewBox="0 0 200 140"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
            aria-hidden="true"
            focusable="false"
            class="h-32 w-auto shrink-0 md:h-36"
        >
            <circle cx="100" cy="72" r="66" class="fill-sand-100 dark:fill-white/5" />
            <circle cx="78" cy="84" r="34" stroke-width="2" class="fill-secondary-500/15 stroke-secondary-600 dark:stroke-secondary-400" />
            <circle cx="122" cy="84" r="34" stroke-width="2" class="fill-accent-400/20 stroke-accent-600 dark:stroke-accent-400" />
            <circle cx="100" cy="52" r="34" stroke-width="2" class="fill-primary-500/15 stroke-primary-600 dark:stroke-primary-400" />
            <circle cx="100" cy="32" r="6" class="fill-primary-600 dark:fill-primary-400" />
            <circle cx="58" cy="96" r="6" class="fill-secondary-600 dark:fill-secondary-400" />
            <circle cx="142" cy="96" r="6" class="fill-accent-500 dark:fill-accent-400" />
            <circle cx="100" cy="74" r="9" stroke-width="2" class="fill-white stroke-primary-600 dark:fill-gray-900 dark:stroke-primary-400" />
            <rect x="162" y="14" width="18" height="18" class="fill-accent-300/60 dark:fill-accent-400/30" />
            <rect x="162" y="14" width="18" height="18" transform="rotate(45 171 23)" class="fill-accent-300/60 dark:fill-accent-400/30" />
            <rect x="20" y="104" width="12" height="12" class="fill-primary-300/50 dark:fill-primary-400/25" />
            <rect x="20" y="104" width="12" height="12" transform="rotate(45 26 110)" class="fill-primary-300/50 dark:fill-primary-400/25" />
        </svg>
    </div>

    <section
        aria-labelledby="onboarding-spaces-suggestions"
        class="flex flex-col gap-4 rounded-card border border-dashed border-gray-300 p-4 sm:p-5 dark:border-white/15"
    >
        <div class="flex flex-col gap-1">
            <h3 id="onboarding-spaces-suggestions" class="text-sm font-semibold text-gray-950 dark:text-white">
                {{ __('onboarding.steps.spaces.suggestions.heading') }}
            </h3>

            <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                {{ __('onboarding.steps.spaces.suggestions.text') }}
            </p>
        </div>

        @if (count($selectedCauses))
            <ul role="list" class="flex flex-wrap gap-2" aria-label="{{ __('onboarding.steps.spaces.suggestions.interests_label') }}">
                @foreach ($selectedCauses as $selectedCause)
                    <li
                        class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1 text-sm text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100"
                    >
                        <span
                            class="size-2.5 shrink-0 rounded-full"
                            style="background-color: {{ $selectedCause['color'] }};"
                            aria-hidden="true"
                        ></span>
                        {{ $selectedCause['label'] }}
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-sm text-gray-600 dark:text-gray-300">
                {{ __('onboarding.steps.spaces.suggestions.no_interests') }}
            </p>
        @endif

        <ol role="list" class="grid gap-3 sm:grid-cols-3">
            @foreach ([1, 2, 3] as $slot)
                <li class="flex items-center gap-3 rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                    <span
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg border border-dashed border-gray-300 text-sm font-semibold text-gray-600 dark:border-white/20 dark:text-gray-400"
                        aria-hidden="true"
                    >
                        {{ $slot }}
                    </span>

                    <span class="text-xs leading-snug text-gray-600 dark:text-gray-300">
                        {{ __('onboarding.steps.spaces.suggestions.slot', ['number' => $slot]) }}
                    </span>
                </li>
            @endforeach
        </ol>
    </section>

    @if ($isTeacher)
        <div
            class="flex items-start gap-3 rounded-card bg-secondary-50 p-4 ring-1 ring-secondary-600/15 dark:bg-secondary-500/10 dark:ring-secondary-400/20"
        >
            <span
                class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white text-secondary-700 shadow-sm dark:bg-gray-900 dark:text-secondary-300"
                aria-hidden="true"
            >
                <x-filament::icon :icon="Heroicon::OutlinedPlusCircle" />
            </span>

            <div class="flex min-w-0 flex-col gap-1">
                <h3 class="text-sm font-semibold text-secondary-900 dark:text-secondary-100">
                    {{ __('onboarding.steps.spaces.teacher.heading') }}
                </h3>

                <p class="text-sm leading-relaxed text-secondary-900/80 dark:text-secondary-100/80">
                    {{ __('onboarding.steps.spaces.teacher.text') }}
                </p>
            </div>
        </div>
    @else
        <ul role="list" class="grid gap-3 sm:grid-cols-3">
            @foreach ([
                ['icon' => Heroicon::OutlinedChatBubbleLeftRight, 'key' => 'discuss'],
                ['icon' => Heroicon::OutlinedLightBulb, 'key' => 'learn'],
                ['icon' => Heroicon::OutlinedHandRaised, 'key' => 'act'],
            ] as $feature)
                <li class="flex items-start gap-3">
                    <span
                        class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300"
                        aria-hidden="true"
                    >
                        <x-filament::icon :icon="$feature['icon']" :size="IconSize::Small" />
                    </span>

                    <span class="text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ __("onboarding.steps.spaces.student.{$feature['key']}") }}
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</div>

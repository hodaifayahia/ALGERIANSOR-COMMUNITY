{{--
    Onboarding step 4: "your first action". Each card finishes the wizard (saving the photo and the
    interests), then opens its destination; the wizard's own button finishes and opens the hub.
    Data: $firstActions (list of {destination, icon, title, description, cta, done}).
--}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
@endphp

<div class="flex flex-col gap-5">
    <div class="flex flex-col gap-1.5">
        <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
            {{ __('onboarding.steps.first_action.heading') }}
        </h2>

        <p class="max-w-2xl text-sm leading-relaxed text-gray-600 dark:text-gray-300">
            {{ __('onboarding.steps.first_action.text') }}
        </p>
    </div>

    <ul role="list" class="grid gap-3 md:grid-cols-3">
        @foreach ($firstActions as $firstAction)
            <li class="flex">
                <article
                    class="flex w-full flex-col gap-3 rounded-card border border-gray-200 bg-white p-4 shadow-soft dark:border-white/10 dark:bg-white/5"
                    aria-labelledby="onboarding-first-action-{{ $firstAction['destination'] }}"
                >
                    <span
                        class="flex size-10 items-center justify-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-400/10 dark:text-primary-300"
                        aria-hidden="true"
                    >
                        <x-filament::icon :icon="$firstAction['icon']" />
                    </span>

                    <h3
                        id="onboarding-first-action-{{ $firstAction['destination'] }}"
                        class="text-sm font-semibold text-gray-950 dark:text-white"
                    >
                        {{ $firstAction['title'] }}
                    </h3>

                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                        {{ $firstAction['description'] }}
                    </p>

                    <div class="mt-auto pt-1">
                        @if ($firstAction['done'])
                            <span
                                class="inline-flex items-center gap-1.5 rounded-full bg-secondary-50 px-3 py-1 text-xs font-semibold text-secondary-800 ring-1 ring-secondary-600/20 dark:bg-secondary-500/10 dark:text-secondary-200 dark:ring-secondary-400/30"
                            >
                                <x-filament::icon :icon="Heroicon::CheckCircle" :size="IconSize::Small" />
                                {{ __('onboarding.first_actions.done') }}
                            </span>
                        @else
                            <x-filament::button
                                type="button"
                                color="gray"
                                size="sm"
                                wire:click="finish({{ \Illuminate\Support\Js::from($firstAction['destination']) }})"
                                wire:target="finish"
                            >
                                {{ $firstAction['cta'] }}
                            </x-filament::button>
                        @endif
                    </div>
                </article>
            </li>
        @endforeach
    </ul>

    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
        {{ __('onboarding.steps.first_action.finish_hint') }}
    </p>
</div>

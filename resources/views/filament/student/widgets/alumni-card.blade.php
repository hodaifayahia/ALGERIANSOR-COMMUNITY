{{--
    App\Filament\Student\Widgets\AlumniCard — alumni card of the student hub (graduated members only).
    Variables: $graduationYear (?int), $history (list of label/value), $upcoming (list of key/icon), $profileUrl.
--}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-widgets::widget class="asr-alumni-card">
    <x-asr.card
        id="asr-alumni-card"
        :heading="$graduationYear !== null ? __('alumni.card.heading', ['year' => $graduationYear]) : __('alumni.card.heading_without_year')"
        :description="__('alumni.card.description')"
        :icon="Heroicon::OutlinedCheckBadge"
        icon-color="accent"
    >
        <x-slot name="actions">
            <span
                class="inline-flex items-center gap-1 rounded-full bg-accent-100 px-2.5 py-0.5 text-xs font-semibold text-accent-900 dark:bg-accent-400/15 dark:text-accent-200"
            >
                <x-filament::icon :icon="Heroicon::OutlinedCheckBadge" :size="IconSize::Small" />
                {{ __('enums.member_type.alumni') }}
            </span>
        </x-slot>

        <div class="grid gap-6 lg:grid-cols-2">
            <section aria-labelledby="asr-alumni-history" class="flex min-w-0 flex-col gap-3">
                <div class="flex flex-col gap-1">
                    <h3 id="asr-alumni-history" class="text-sm font-semibold text-gray-950 dark:text-white">
                        {{ __('alumni.card.history.heading') }}
                    </h3>

                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        {{ __('alumni.card.history.description') }}
                    </p>
                </div>

                @if (count($history))
                    <dl class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3">
                        @foreach ($history as $item)
                            <div class="flex min-w-0 flex-col gap-0.5 rounded-xl bg-gray-50 px-3 py-2.5 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
                                <dt class="text-xs text-gray-600 dark:text-gray-400">{{ $item['label'] }}</dt>
                                <dd class="text-sm font-semibold break-words text-gray-950 dark:text-white">{{ $item['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </section>

            <section aria-labelledby="asr-alumni-later" class="flex min-w-0 flex-col gap-3">
                <div class="flex flex-col gap-1">
                    <h3 id="asr-alumni-later" class="text-sm font-semibold text-gray-950 dark:text-white">
                        {{ __('alumni.card.later.heading') }}
                    </h3>

                    <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        {{ __('alumni.card.later.description') }}
                    </p>
                </div>

                <ul role="list" class="flex flex-col gap-3">
                    @foreach ($upcoming as $item)
                        <li class="flex items-start gap-3">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-accent-50 text-accent-800 dark:bg-accent-400/15 dark:text-accent-300"
                                aria-hidden="true"
                            >
                                <x-filament::icon :icon="$item['icon']" :size="IconSize::Small" />
                            </span>

                            <span class="flex min-w-0 flex-col gap-0.5">
                                <span class="flex flex-wrap items-center gap-2 text-sm font-semibold text-gray-950 dark:text-white">
                                    {{ __('alumni.card.later.items.'.$item['key'].'.title') }}

                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                        {{ __('alumni.card.later.badge') }}
                                    </span>
                                </span>

                                <span class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                                    {{ __('alumni.card.later.items.'.$item['key'].'.description') }}
                                </span>
                            </span>
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <x-slot name="footer">
            <a
                href="{{ $profileUrl }}"
                class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:text-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-300 dark:hover:text-primary-200"
            >
                {{ __('alumni.card.profile_link') }}
                <x-filament::icon :icon="Heroicon::ArrowRight" :size="IconSize::Small" class="rtl:-scale-x-100" />
            </a>
        </x-slot>
    </x-asr.card>
</x-filament-widgets::widget>

{{--
    App\Filament\Student\Pages\Dashboard — "My hub" of students and staff members.
--}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <x-asr.greeting :user="$member" :eyebrow="$today" :subtitle="$subtitle">
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-secondary-50 px-3 py-1 text-xs font-semibold text-secondary-800 ring-1 ring-secondary-600/20 dark:bg-secondary-500/10 dark:text-secondary-200 dark:ring-secondary-400/30"
            >
                @include('filament.student.partials.seedling-icon', ['class' => 'size-4'])
                {{ __('dashboard.level.chip', ['level' => __('dashboard.level.levels.seed')]) }}
            </span>

            <x-slot name="aside">
                <a
                    href="#asr-profile-completion"
                    class="group flex items-center gap-3 rounded-card bg-white/80 p-3 ring-1 ring-gray-950/5 backdrop-blur transition hover:ring-primary-600/30 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:bg-gray-900/70 dark:ring-white/10"
                >
                    <x-asr.progress-ring :value="$checklist['percentage']" :size="72" :stroke="7" :label="__('dashboard.completion.ring_label')" />

                    <span class="flex flex-col">
                        <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('dashboard.completion.short') }}</span>
                        <span class="text-xs text-gray-600 dark:text-gray-400">
                            {{ __('dashboard.completion.count', ['done' => $checklist['completed'], 'total' => $checklist['total']]) }}
                        </span>
                    </span>
                </a>
            </x-slot>
        </x-asr.greeting>

        @if ($showsAlumniCard)
            @livewire(\App\Filament\Student\Widgets\AlumniCard::class, key('asr-alumni-card'))
        @endif

        @php($campusWidgets = array_values(array_filter($this->getWidgets(), fn (string $widget): bool => $widget::canView())))
        @if ($campusWidgets !== [])
            <div class="grid gap-6 lg:grid-cols-3">
                @foreach ($campusWidgets as $campusWidget)
                    @livewire($campusWidget, key('asr-campus-'.class_basename($campusWidget)))
                @endforeach
            </div>
        @endif

        <section
            aria-labelledby="asr-level-journey"
            class="flex flex-col gap-4 rounded-card border border-gray-200/80 bg-white p-4 shadow-soft sm:flex-row sm:items-center sm:justify-between sm:p-5 dark:border-white/10 dark:bg-gray-900"
        >
            <div class="flex min-w-0 flex-col gap-1">
                <h2 id="asr-level-journey" class="text-sm font-semibold text-gray-950 dark:text-white">
                    {{ __('dashboard.level.heading') }}
                </h2>

                <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                    {{ __('dashboard.level.description') }}
                </p>
            </div>

            <ol role="list" class="flex shrink-0 items-center gap-2" aria-label="{{ __('dashboard.level.journey_label') }}">
                @foreach (['seed', 'palm', 'oasis'] as $level)
                    @php($isCurrent = $level === 'seed')

                    <li class="flex items-center gap-2">
                        <span
                            @class([
                                'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold',
                                'bg-secondary-700 text-white' => $isCurrent,
                                'bg-gray-100 text-gray-600 dark:bg-white/10 dark:text-gray-300' => ! $isCurrent,
                            ])
                            @if ($isCurrent) aria-current="step" @endif
                        >
                            @if ($isCurrent)
                                @include('filament.student.partials.seedling-icon', ['class' => 'size-3.5'])
                            @else
                                <x-filament::icon :icon="Heroicon::LockClosed" :size="IconSize::Small" />
                            @endif

                            {{ __("dashboard.level.levels.{$level}") }}
                            <span class="sr-only">({{ $isCurrent ? __('dashboard.level.current') : __('dashboard.level.locked') }})</span>
                        </span>

                        @if (! $loop->last)
                            <span class="h-px w-4 bg-gray-300 dark:bg-white/20" aria-hidden="true"></span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="grid gap-6 lg:grid-cols-5">
            <x-asr.card
                id="asr-profile-completion"
                class="scroll-mt-24 lg:col-span-3"
                :heading="__('dashboard.completion.heading')"
                :description="__('dashboard.completion.description')"
                :icon="Heroicon::OutlinedClipboardDocumentCheck"
            >
                <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-start">
                    <x-asr.progress-ring
                        :value="$checklist['percentage']"
                        :label="__('dashboard.completion.ring_label')"
                        :caption="__('dashboard.completion.ring_caption')"
                    />

                    <x-asr.checklist class="w-full min-w-0 flex-1" :items="$checklist['items']" />
                </div>
            </x-asr.card>

            <x-asr.card
                class="lg:col-span-2"
                :heading="__('dashboard.interests.heading')"
                :description="__('dashboard.interests.description')"
                :icon="Heroicon::OutlinedHeart"
                icon-color="secondary"
            >
                @if (count($interests))
                    <ul role="list" class="flex flex-wrap gap-2">
                        @foreach ($interests as $interest)
                            <li
                                class="inline-flex items-center gap-2 rounded-full border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-800 dark:border-white/10 dark:bg-white/5 dark:text-gray-100"
                            >
                                <span class="size-2.5 shrink-0 rounded-full" style="background-color: {{ $interest['color'] }};" aria-hidden="true"></span>
                                {{ $interest['label'] }}
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-asr.empty-state
                        :icon="Heroicon::OutlinedHeart"
                        :heading="__('dashboard.interests.empty.heading')"
                        :description="__('dashboard.interests.empty.description')"
                        color="secondary"
                    />
                @endif

                <x-slot name="footer">
                    <a
                        href="{{ $profileUrl }}"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:text-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-300 dark:hover:text-primary-200"
                    >
                        {{ __('dashboard.interests.edit') }}
                        <x-filament::icon :icon="Heroicon::ArrowRight" :size="IconSize::Small" class="rtl:-scale-x-100" />
                    </a>
                </x-slot>
            </x-asr.card>
        </div>

        <x-asr.next-steps
            :heading="__('dashboard.next.heading')"
            :description="__('dashboard.next.description')"
            :steps="$nextSteps"
        />

        <section aria-labelledby="asr-coming-soon" class="flex flex-col gap-4">
            <div class="flex flex-col gap-1">
                <h2 id="asr-coming-soon" class="text-base font-semibold text-gray-950 dark:text-white">
                    {{ __('dashboard.teasers.student.heading') }}
                </h2>

                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ __('dashboard.teasers.student.description') }}
                </p>
            </div>

            <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($teasers as $teaser)
                    <li>
                        <x-asr.empty-state
                            :icon="$teaser['icon']"
                            :color="$teaser['color']"
                            :badge="filled($teaser['url'] ?? null) ? null : __('dashboard.teasers.badge')"
                            :heading="__('dashboard.teasers.student.items.'.$teaser['key'].'.title')"
                            :description="__('dashboard.teasers.student.items.'.$teaser['key'].'.description')"
                        >
                            @if (filled($teaser['url'] ?? null))
                                <x-filament::button tag="a" :href="$teaser['url']" size="sm" color="gray">
                                    {{ __('dashboard.teasers.student.items.'.$teaser['key'].'.cta') }}
                                </x-filament::button>
                            @endif
                        </x-asr.empty-state>
                    </li>
                @endforeach
            </ul>
        </section>

        <x-asr.programme />
    </div>
</x-filament-panels::page>

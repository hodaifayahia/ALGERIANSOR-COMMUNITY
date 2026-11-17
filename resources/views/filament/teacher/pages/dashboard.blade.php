{{--
    App\Filament\Teacher\Pages\Dashboard — the teacher workspace.
--}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <x-asr.greeting :user="$member" :eyebrow="$today" :subtitle="$subtitle">
            <span
                class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-800 ring-1 ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-200 dark:ring-primary-400/30"
            >
                <x-filament::icon :icon="Heroicon::AcademicCap" :size="IconSize::Small" />
                {{ $roleLabel }}
            </span>

            <x-slot name="aside">
                <a
                    href="#asr-profile-completion"
                    class="flex items-center gap-3 rounded-card bg-white/80 p-3 ring-1 ring-gray-950/5 backdrop-blur transition hover:ring-primary-600/30 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:bg-gray-900/70 dark:ring-white/10"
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

        @php($campusWidgets = array_values(array_filter($this->getWidgets(), fn (string $widget): bool => $widget::canView())))
        @if ($campusWidgets !== [])
            <div class="grid gap-6 lg:grid-cols-3">
                @foreach ($campusWidgets as $campusWidget)
                    @livewire($campusWidget, key('asr-campus-'.class_basename($campusWidget)))
                @endforeach
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-5">
            <x-asr.card
                class="lg:col-span-2"
                :heading="__('dashboard.teacher.placement.heading')"
                :description="__('dashboard.teacher.placement.description')"
                :icon="Heroicon::OutlinedBuildingLibrary"
                icon-color="secondary"
            >
                @if ($faculty !== null)
                    <dl class="grid gap-4">
                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('models.attributes.faculty') }}</dt>
                            <dd class="text-sm font-semibold text-gray-950 dark:text-white">
                                {{ $faculty['name'] }}
                                @if (filled($faculty['short_name']))
                                    <span class="ms-1 font-normal text-gray-600 dark:text-gray-400">({{ $faculty['short_name'] }})</span>
                                @endif
                            </dd>
                        </div>

                        <div class="flex flex-col gap-0.5">
                            <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('models.attributes.department') }}</dt>
                            <dd class="text-sm font-semibold text-gray-950 dark:text-white">
                                {{ $department ?? __('dashboard.teacher.placement.missing_department') }}
                            </dd>
                        </div>

                        <div class="grid grid-cols-2 gap-4">
                            <div class="flex flex-col gap-0.5">
                                <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('models.attributes.employee_id') }}</dt>
                                <dd class="text-sm text-gray-950 dark:text-white" dir="ltr">{{ $employeeId ?? '—' }}</dd>
                            </div>

                            <div class="flex flex-col gap-0.5">
                                <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('dashboard.teacher.placement.member_since') }}</dt>
                                <dd class="text-sm text-gray-950 dark:text-white">{{ $memberSince ?? '—' }}</dd>
                            </div>
                        </div>
                    </dl>
                @else
                    <x-asr.empty-state
                        :icon="Heroicon::OutlinedBuildingLibrary"
                        :heading="__('dashboard.teacher.placement.empty.heading')"
                        :description="__('dashboard.teacher.placement.empty.description')"
                        color="secondary"
                    />
                @endif

                <x-slot name="footer">
                    <a
                        href="{{ $profileUrl }}"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:text-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-300 dark:hover:text-primary-200"
                    >
                        {{ __('dashboard.teacher.placement.edit') }}
                        <x-filament::icon :icon="Heroicon::ArrowRight" :size="IconSize::Small" class="rtl:-scale-x-100" />
                    </a>
                </x-slot>
            </x-asr.card>

            <x-asr.card
                id="asr-profile-completion"
                class="scroll-mt-24 lg:col-span-3"
                :heading="__('dashboard.completion.heading')"
                :description="__('dashboard.completion.teacher_description')"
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
        </div>

        <x-asr.next-steps
            :heading="__('dashboard.next.heading')"
            :description="__('dashboard.next.description')"
            :steps="$nextSteps"
        />

        <section aria-labelledby="asr-teaching-tools" class="flex flex-col gap-4">
            <div class="flex flex-col gap-1">
                <h2 id="asr-teaching-tools" class="text-base font-semibold text-gray-950 dark:text-white">
                    {{ __('dashboard.teasers.teacher.heading') }}
                </h2>

                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ __('dashboard.teasers.teacher.description') }}
                </p>
            </div>

            <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($tools as $tool)
                    <li>
                        <x-asr.empty-state
                            :icon="$tool['icon']"
                            :color="$tool['color']"
                            :badge="filled($tool['url'] ?? null) ? null : __('dashboard.teasers.badge')"
                            :heading="__('dashboard.teasers.teacher.items.'.$tool['key'].'.title')"
                            :description="__('dashboard.teasers.teacher.items.'.$tool['key'].'.description')"
                        >
                            @if (filled($tool['url'] ?? null))
                                <x-filament::button tag="a" :href="$tool['url']" size="sm" color="gray">
                                    {{ __('dashboard.teasers.teacher.items.'.$tool['key'].'.cta') }}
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

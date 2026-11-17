{{--
    App\Filament\Admin\Pages\Reports (Phase 9 contract §8.1). Owner: p9-insights. One card per export the member may
    start; the exports themselves are the header actions of the page.
--}}
<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('insights.reports.description') }}</p>

        @php($exports = $this->availableExports())

        @if ($exports === [])
            <x-filament::section>
                <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('insights.reports.none') }}</p>
            </x-filament::section>
        @else
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($exports as $export)
                    <x-filament::section
                        :heading="__('insights.reports.' . $export . '.title')"
                        :icon="\App\Filament\Admin\Pages\Reports::EXPORTS[$export][2]"
                    >
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('insights.reports.' . $export . '.description') }}</p>
                    </x-filament::section>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>

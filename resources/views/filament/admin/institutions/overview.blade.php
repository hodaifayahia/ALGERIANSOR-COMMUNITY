{{--
    Institutions overview of the admin dashboard (App\Filament\Admin\Widgets\InstitutionsOverview): one row per
    institution and a totals row. Variables: $rows, $totals, $memberTypes (member type value => column label).
    A real data table (caption, column and row headers) that scrolls horizontally on narrow screens.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $numberCell = 'px-3 py-3 text-center tabular-nums text-gray-950 dark:text-white';
    $headerCell = 'px-3 py-3 text-xs font-semibold text-gray-600 dark:text-gray-300';
@endphp

<x-filament-widgets::widget class="asr-institutions-overview">
    <x-filament::section
        :icon="Heroicon::OutlinedBuildingLibrary"
        icon-color="primary"
        :heading="__('institutions.overview.heading')"
        :description="__('institutions.overview.description')"
    >
        @if ($rows === [])
            <p class="text-sm text-gray-600 dark:text-gray-300">
                {{ __('institutions.overview.empty') }}
            </p>
        @else
            <div class="-mx-2 overflow-x-auto">
                <table class="w-full min-w-max divide-y divide-gray-200 text-sm dark:divide-white/10">
                    <caption class="sr-only">{{ __('institutions.overview.heading') }}</caption>

                    <thead>
                        <tr>
                            <th scope="col" class="{{ $headerCell }} text-start">
                                {{ __('institutions.overview.columns.institution') }}
                            </th>

                            @foreach ($memberTypes as $memberType => $memberTypeLabel)
                                <th scope="col" class="{{ $headerCell }} text-center">
                                    {{ $memberTypeLabel }}
                                </th>
                            @endforeach

                            <th scope="col" class="{{ $headerCell }} text-center">
                                {{ __('institutions.overview.columns.members') }}
                            </th>
                            <th scope="col" class="{{ $headerCell }} text-center">
                                {{ __('institutions.overview.columns.faculties') }}
                            </th>
                            <th scope="col" class="{{ $headerCell }} text-center">
                                {{ __('institutions.overview.columns.pending') }}
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($rows as $row)
                            @php
                                $institution = $row['institution'];
                            @endphp

                            <tr wire:key="institution-overview-{{ $institution->getKey() }}">
                                <th scope="row" class="px-3 py-3 text-start font-medium text-gray-950 dark:text-white">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if (filled($row['url']))
                                            <a
                                                href="{{ $row['url'] }}"
                                                class="text-primary-700 hover:underline focus-visible:underline dark:text-primary-400"
                                                aria-label="{{ __('institutions.overview.open', ['institution' => $institution->name]) }}"
                                            >
                                                {{ $institution->name }}
                                            </a>
                                        @else
                                            <span>{{ $institution->name }}</span>
                                        @endif

                                        <x-filament::badge color="gray" size="sm">
                                            <span dir="ltr">{{ $institution->code }}</span>
                                        </x-filament::badge>

                                        @unless ($institution->is_active)
                                            <x-filament::badge color="warning" size="sm">
                                                {{ __('institutions.overview.inactive') }}
                                            </x-filament::badge>
                                        @endunless
                                    </div>
                                </th>

                                @foreach ($memberTypes as $memberType => $memberTypeLabel)
                                    <td class="{{ $numberCell }}">{{ $row['members'][$memberType] }}</td>
                                @endforeach

                                <td class="{{ $numberCell }} font-semibold">{{ $row['total'] }}</td>
                                <td class="{{ $numberCell }}">{{ $row['faculties'] }}</td>
                                <td class="{{ $numberCell }}">
                                    @if ($row['pending'] > 0)
                                        <x-filament::badge color="warning" size="sm" class="inline-flex">
                                            {{ $row['pending'] }}
                                        </x-filament::badge>
                                    @else
                                        {{ 0 }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>

                    @if (count($rows) > 1)
                        <tfoot class="border-t border-gray-200 dark:border-white/10">
                            <tr>
                                <th scope="row" class="px-3 py-3 text-start font-semibold text-gray-950 dark:text-white">
                                    {{ __('institutions.overview.totals') }}
                                </th>

                                @foreach ($memberTypes as $memberType => $memberTypeLabel)
                                    <td class="{{ $numberCell }} font-semibold">{{ $totals['members'][$memberType] }}</td>
                                @endforeach

                                <td class="{{ $numberCell }} font-semibold">{{ $totals['total'] }}</td>
                                <td class="{{ $numberCell }} font-semibold">{{ $totals['faculties'] }}</td>
                                <td class="{{ $numberCell }} font-semibold">{{ $totals['pending'] }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

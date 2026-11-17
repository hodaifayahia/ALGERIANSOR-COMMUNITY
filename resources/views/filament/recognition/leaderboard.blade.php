{{--
    App\Filament\Shared\Pages\Recognition\LeaderboardPage (Phase 8 contract §8.1, ADR P8-J): period tabs, the ranked
    students of the institution (private profiles anonymised), the viewer's row highlighted or appended.
--}}
@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-filament::tabs :label="__('navigation.pages.leaderboard')">
                @foreach ($periods as $periodCase)
                    <x-filament::tabs.item
                        :active="$currentPeriod === $periodCase"
                        wire:click="setPeriod('{{ $periodCase->value }}')"
                    >
                        {{ $periodCase->getLabel() }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>

            @if ($institutionOptions !== [])
                <label class="flex items-center gap-2 text-sm">
                    <span class="text-gray-600 dark:text-gray-300">{{ __('recognition.leaderboard.institution') }}</span>
                    <x-filament::input.wrapper>
                        <x-filament::input.select wire:model.live="institution">
                            @foreach ($institutionOptions as $id => $name)
                                <option value="{{ $id }}" @selected($currentInstitution === (int) $id)>{{ $name }}</option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </label>
            @endif
        </div>

        <x-filament::section :description="__('recognition.leaderboard.description')">
            @if ($rows === [])
                <x-asr.empty-state :icon="Heroicon::OutlinedChartBar" :heading="__('recognition.leaderboard.empty')" />
            @else
                <ol class="divide-y divide-gray-100 dark:divide-white/10" aria-label="{{ __('navigation.pages.leaderboard') }}">
                    @foreach (array_merge($rows, $ownRow === null ? [] : [$ownRow]) as $row)
                        @php($isViewer = $row['user_id'] === $viewerId)
                        <li @class([
                            'flex items-center gap-3 px-2 py-2',
                            'rounded-lg bg-primary-50 dark:bg-primary-400/10' => $isViewer,
                            'mt-2 border-t-2 border-dashed border-gray-200 dark:border-white/10' => $ownRow !== null && $row === $ownRow,
                        ])>
                            <span class="w-10 shrink-0 text-center text-lg font-semibold text-gray-950 dark:text-white">{{ $row['rank'] }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm text-gray-950 dark:text-white">
                                {{ $row['name'] }}
                                @if ($isViewer)
                                    <x-filament::badge color="primary" class="ms-2 inline-flex">{{ __('recognition.leaderboard.you') }}</x-filament::badge>
                                @endif
                            </span>
                            <span class="shrink-0 text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('recognition.points_value', ['count' => \Illuminate\Support\Number::format($row['points'])]) }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif

            @if ($isStudent && $ownRow === null && ! in_array($viewerId, array_column($rows, 'user_id'), true))
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">{{ __('recognition.leaderboard.not_ranked') }}</p>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>

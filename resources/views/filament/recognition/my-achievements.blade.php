{{--
    App\Filament\Shared\Pages\Recognition\MyAchievements (Phase 8 contract §8.1): points, rank, badges earned and to earn,
    latest ledger rows.
--}}
@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('recognition.achievements.points_all') }}</p>
                <p class="mt-1 text-3xl font-semibold text-gray-950 dark:text-white">{{ \Illuminate\Support\Number::format($pointsAll) }}</p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('recognition.achievements.points_month') }}</p>
                <p class="mt-1 text-3xl font-semibold text-gray-950 dark:text-white">{{ \Illuminate\Support\Number::format($pointsMonth) }}</p>
            </x-filament::section>

            <x-filament::section>
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('recognition.achievements.rank') }}</p>
                @if ($rank !== null)
                    <p class="mt-1 text-3xl font-semibold text-gray-950 dark:text-white">{{ __('recognition.widget.rank_value', ['rank' => $rank]) }}</p>
                @else
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ __('recognition.achievements.not_ranked') }}</p>
                @endif
            </x-filament::section>
        </div>

        <x-filament::section :heading="__('recognition.achievements.earned_heading')" :icon="Heroicon::OutlinedTrophy">
            @if ($earned->isEmpty())
                <x-asr.empty-state
                    :icon="Heroicon::OutlinedTrophy"
                    :heading="__('recognition.achievements.earned_empty')"
                />
            @else
                <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($earned as $held)
                        <li class="rounded-xl border border-gray-200 p-3 dark:border-white/10">
                            <div class="min-w-0 space-y-1">
                                <x-filament::badge :color="$held->badge->color" :icon="$held->badge->heroicon()" size="lg">{{ $held->badge->name }}</x-filament::badge>
                                @if (filled($held->badge->description))
                                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ $held->badge->description }}</p>
                                @endif
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ __('recognition.achievements.awarded_on', ['date' => $held->awarded_at->translatedFormat('j F Y')]) }}</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('recognition.achievements.locked_heading')" :icon="Heroicon::OutlinedLockClosed">
            @if ($locked->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('recognition.achievements.locked_empty') }}</p>
            @else
                <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($locked as $item)
                        <li class="rounded-xl border border-dashed border-gray-300 p-3 dark:border-white/15">
                            <div class="min-w-0 space-y-1">
                                <x-filament::badge color="gray" :icon="$item['badge']->heroicon()" size="lg">{{ $item['badge']->name }}</x-filament::badge>
                                @if (filled($item['badge']->description))
                                    <p class="text-sm text-gray-600 dark:text-gray-300">{{ $item['badge']->description }}</p>
                                @endif
                                <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $item['percent'] }}">
                                    <div class="h-full rounded-full bg-primary-500" style="width: {{ $item['percent'] }}%"></div>
                                </div>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('recognition.achievements.progress', ['value' => \Illuminate\Support\Number::format($item['value'], maxPrecision: 2), 'threshold' => \Illuminate\Support\Number::format($item['threshold'])]) }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('recognition.achievements.ledger_heading')" :icon="Heroicon::OutlinedListBullet">
            @if ($entries->isEmpty())
                <p class="text-sm text-gray-600 dark:text-gray-300">{{ __('recognition.achievements.ledger_empty') }}</p>
            @else
                <ul class="divide-y divide-gray-100 dark:divide-white/10">
                    @foreach ($entries as $entry)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm text-gray-950 dark:text-white">{{ $entry['label'] }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $entry['date']?->translatedFormat('j F Y') }}</p>
                            </div>
                            <x-filament::badge :color="$entry['points'] >= 0 ? 'success' : 'danger'">
                                <span dir="ltr">{{ $entry['points'] > 0 ? '+' : '' }}{{ $entry['points'] }}</span>
                            </x-filament::badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    </div>
</x-filament-panels::page>

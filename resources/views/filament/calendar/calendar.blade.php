{{--
    App\Filament\Shared\Pages\Calendar\Calendar (Phases 5-6 contract §8.1): month navigation, month grid (7 columns,
    week from Saturday in Arabic, Monday otherwise) or list grouped by day; entries coloured by kind and linked.
    Owner: p6-volunteering.
--}}
@php
    use App\Enums\CalendarEntryKind;
    use Carbon\CarbonImmutable;
    use Filament\Support\Icons\Heroicon;

    $locale = app()->getLocale();
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-4">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                <x-filament::icon-button
                    :icon="Heroicon::OutlinedChevronLeft"
                    class="rtl:-scale-x-100"
                    color="gray"
                    wire:click="previousMonth"
                    :label="__('calendar.previous')"
                />
                <h2 class="min-w-0 flex-1 text-center sm:min-w-40 sm:flex-none text-lg font-semibold text-gray-950 dark:text-white" aria-live="polite">
                    {{ $this->monthLabel() }}
                </h2>
                <x-filament::icon-button
                    :icon="Heroicon::OutlinedChevronRight"
                    class="rtl:-scale-x-100"
                    color="gray"
                    wire:click="nextMonth"
                    :label="__('calendar.next')"
                />
                <x-filament::button color="gray" size="sm" wire:click="currentMonth">
                    {{ __('calendar.today') }}
                </x-filament::button>
            </div>

            <x-filament::tabs :label="__('calendar.views.label')">
                <x-filament::tabs.item :active="$this->display === 'month'" :icon="Heroicon::OutlinedCalendarDays" wire:click="$set('display', 'month')">
                    {{ __('calendar.views.month') }}
                </x-filament::tabs.item>
                <x-filament::tabs.item :active="$this->display === 'list'" :icon="Heroicon::OutlinedListBullet" wire:click="$set('display', 'list')">
                    {{ __('calendar.views.list') }}
                </x-filament::tabs.item>
            </x-filament::tabs>
        </div>

        <ul class="flex flex-wrap gap-2" aria-label="{{ __('calendar.legend') }}">
            @foreach (CalendarEntryKind::cases() as $kind)
                <li><x-filament::badge :color="$kind->getColor()" size="sm">{{ $kind->getLabel() }}</x-filament::badge></li>
            @endforeach
        </ul>

        @if ($this->display === 'list')
            @php($days = $this->days())

            @if ($days->isEmpty())
                <x-asr.empty-state :icon="Heroicon::OutlinedCalendar" :heading="__('calendar.empty')" />
            @else
                <ol role="list" class="flex flex-col gap-4">
                    @foreach ($days as $date => $entries)
                        <li wire:key="day-{{ $date }}">
                            <x-filament::section :heading="CarbonImmutable::parse($date)->locale($locale)->isoFormat('dddd LL')">
                                <ul role="list" class="divide-y divide-gray-950/5 dark:divide-white/10">
                                    @foreach ($entries as $entry)
                                        <li class="flex flex-col gap-1 py-2 sm:flex-row sm:items-center sm:gap-4">
                                            <span class="w-32 shrink-0 text-sm text-gray-600 dark:text-gray-400" dir="ltr">
                                                {{ $entry->startsAt->format('H:i') }} – {{ $entry->endsAt->format('H:i') }}
                                            </span>
                                            <div class="flex min-w-0 flex-1 flex-wrap items-center gap-2">
                                                <x-filament::badge :color="$entry->kind->getColor()" size="sm">{{ $entry->kind->getLabel() }}</x-filament::badge>
                                                @if ($entry->url)
                                                    <a href="{{ $entry->url }}" class="truncate text-sm font-medium text-gray-950 hover:underline dark:text-white">{{ $entry->title }}</a>
                                                @else
                                                    <span class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $entry->title }}</span>
                                                @endif
                                                @if ($entry->location)
                                                    <span class="text-xs text-gray-500 dark:text-gray-400">· {{ $entry->location }}</span>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </x-filament::section>
                        </li>
                    @endforeach
                </ol>
            @endif
        @else
            <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <div class="grid grid-cols-7 border-b border-gray-950/5 text-center text-xs font-medium text-gray-600 dark:border-white/10 dark:text-gray-400" aria-hidden="true">
                    @foreach ($this->weekdays() as $weekday)
                        <div class="px-1 py-2">
                            <span class="sm:hidden">{{ $weekday['short'] }}</span>
                            <span class="hidden sm:inline">{{ $weekday['long'] }}</span>
                        </div>
                    @endforeach
                </div>

                @foreach ($this->weeks() as $week)
                    <div class="grid grid-cols-7 divide-x divide-gray-950/5 border-b border-gray-950/5 last:border-b-0 rtl:divide-x-reverse dark:divide-white/10 dark:border-white/10">
                        @foreach ($week as $day)
                            <div
                                wire:key="cell-{{ $day['date']->toDateString() }}"
                                @class([
                                    'flex min-h-20 min-w-0 flex-col gap-1 p-1 text-start sm:min-h-28 sm:p-2',
                                    'bg-gray-50 dark:bg-white/5' => ! $day['inMonth'],
                                ])
                            >
                                <span
                                    @class([
                                        'inline-flex h-6 w-6 items-center justify-center rounded-full text-xs',
                                        'bg-primary-600 font-semibold text-white' => $day['isToday'],
                                        'text-gray-950 dark:text-white' => ! $day['isToday'] && $day['inMonth'],
                                        'text-gray-400 dark:text-gray-500' => ! $day['isToday'] && ! $day['inMonth'],
                                    ])
                                    @if ($day['isToday']) aria-current="date" @endif
                                >
                                    <span class="sr-only">{{ $day['date']->locale($locale)->isoFormat('LL') }}</span>
                                    <span aria-hidden="true">{{ $day['date']->day }}</span>
                                </span>

                                @foreach ($day['entries'] as $entry)
                                    <x-filament::badge
                                        :color="$entry->kind->getColor()"
                                        size="sm"
                                        :tag="$entry->url ? 'a' : 'span'"
                                        :href="$entry->url"
                                        class="w-full justify-start truncate"
                                        :tooltip="$entry->kind->getLabel().' · '.$entry->startsAt->format('H:i')"
                                    >
                                        <span class="truncate">{{ $entry->title }}</span>
                                    </x-filament::badge>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-filament-panels::page>

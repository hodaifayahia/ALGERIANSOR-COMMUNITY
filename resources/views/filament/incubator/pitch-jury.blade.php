{{--
    App\Filament\Shared\Pages\Incubator\PitchJury (Phase 7 contract §8.1): the juror's pitch days and the entries of the
    selected one with the scoring action. Owner: p7-mfi.
--}}
@php
    use App\Enums\PitchDayStatus;

    $days = $this->days();
    $selected = $this->selectedDay();
    $entries = $this->entries();
    $canScore = $selected !== null && auth()->user()?->can('score', $selected);
@endphp

<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-3">
        <x-filament::section :heading="__('incubator.sections.jury_days')">
            <ul role="list" class="flex flex-col gap-2">
                @foreach ($days as $day)
                    <li wire:key="day-{{ $day->uuid }}">
                        <button
                            type="button"
                            wire:click="selectDay('{{ $day->uuid }}')"
                            @if ($selected?->is($day)) aria-current="true" @endif
                            @class([
                                'flex w-full flex-col items-start gap-1 rounded-lg p-3 text-start',
                                'bg-primary-50 ring-1 ring-primary-600 dark:bg-primary-950' => $selected?->is($day),
                                'hover:bg-gray-50 dark:hover:bg-white/5' => ! $selected?->is($day),
                            ])
                        >
                            <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ $day->title }}</span>
                            <span class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                {{ $day->held_on->isoFormat('LL') }}
                                <x-filament::badge :color="$day->status->getColor()" size="sm">{{ $day->status->getLabel() }}</x-filament::badge>
                                {{ __('incubator.entries_count', ['count' => $day->entries_count]) }}
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </x-filament::section>

        <div class="flex flex-col gap-4 lg:col-span-2">
            @if ($selected === null)
                <x-asr.empty-state :icon="\Filament\Support\Icons\Heroicon::OutlinedTrophy" :heading="__('incubator.empty_jury')" />
            @else
                @if ($selected->status !== PitchDayStatus::Scoring)
                    <div class="rounded-xl bg-gray-50 p-4 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-300">
                        {{ $selected->status === PitchDayStatus::Closed ? __('incubator.jury_closed') : __('incubator.jury_not_open') }}
                    </div>
                @endif

                @forelse ($entries as $entry)
                    @php($own = $this->ownScore($entry))
                    <x-filament::section wire:key="entry-{{ $entry->uuid }}" data-entry="{{ $entry->uuid }}">
                        <div class="flex flex-col gap-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-col gap-1">
                                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $entry->journey?->venture_name }}</h3>
                                    @if (filled($entry->journey?->tagline))
                                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $entry->journey->tagline }}</p>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($entry->journey)
                                        <x-filament::badge color="gray">{{ $entry->journey->stage->getLabel() }}</x-filament::badge>
                                    @endif
                                    @if ($own)
                                        <x-filament::badge color="success">{{ __('incubator.own_total', ['total' => $own->total]) }}</x-filament::badge>
                                    @endif
                                    @if ($selected->isClosed() && $entry->rank !== null)
                                        <x-filament::badge :color="$entry->is_winner ? 'success' : 'gray'">{{ __('incubator.rank', ['rank' => $entry->rank]) }}</x-filament::badge>
                                    @endif
                                    @if ($canScore)
                                        {{ ($this->scoreEntryAction)(['entry' => $entry->uuid]) }}
                                    @endif
                                </div>
                            </div>
                            @if ($entry->journey?->latestCanvas)
                                @php($canvas = $entry->journey->latestCanvas)
                                <dl class="grid gap-2 text-sm sm:grid-cols-3">
                                    @foreach (['problem', 'solution', 'unique_value_proposition'] as $block)
                                        <div>
                                            <dt class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('incubator.canvas.blocks.'.$block) }}</dt>
                                            <dd class="text-gray-950 dark:text-white">{{ \Illuminate\Support\Str::limit((string) $canvas->{$block}, 300) }}</dd>
                                        </div>
                                    @endforeach
                                </dl>
                            @endif
                        </div>
                    </x-filament::section>
                @empty
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('incubator.empty_entries') }}</p>
                @endforelse
            @endif
        </div>
    </div>
</x-filament-panels::page>

{{--
    App\Filament\Shared\Pages\Volunteering\Volunteering (Phases 5-6 contract §8.1): approved / pending totals, tabs
    open / mine / hours. Owner: p6-volunteering.
--}}
@php
    use App\Filament\Shared\Widgets\VolunteerHoursStat;
    use Filament\Support\Icons\Heroicon;

    $totals = $this->totals();
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <dl class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <dt class="text-sm text-gray-600 dark:text-gray-400">{{ __('volunteering.stats.approved') }}</dt>
                <dd class="mt-1 text-2xl font-semibold text-success-700 dark:text-success-400">
                    {{ __('volunteering.stats.hours_value', ['hours' => VolunteerHoursStat::format($totals['approved'])]) }}
                </dd>
            </div>
            <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <dt class="text-sm text-gray-600 dark:text-gray-400">{{ __('volunteering.stats.pending') }}</dt>
                <dd class="mt-1 text-2xl font-semibold text-warning-700 dark:text-warning-400">
                    {{ __('volunteering.stats.hours_value', ['hours' => VolunteerHoursStat::format($totals['pending'])]) }}
                </dd>
            </div>
        </dl>

        <x-filament::tabs :label="__('volunteering.tabs.label')">
            @foreach ($this->tabs() as $key => $label)
                <x-filament::tabs.item :active="$this->tab === $key" wire:click="$set('tab', '{{ $key }}')">
                    {{ $label }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        @if ($this->tab === 'hours')
            @php($hours = $this->myHours())

            @if ($hours->isEmpty())
                <x-asr.empty-state
                    :icon="Heroicon::OutlinedClock"
                    :heading="__('volunteering.empty_hours.heading')"
                    :description="__('volunteering.empty_hours.description')"
                />
            @else
                @include('filament.volunteering.partials.hours-list', ['hours' => $hours, 'withInitiative' => true, 'deletable' => false])
            @endif
        @else
            @php($initiatives = $this->tab === 'mine' ? $this->myInitiatives() : $this->openInitiatives())
            @php($joined = $this->joinedIds())

            @if ($initiatives->isEmpty())
                <x-asr.empty-state
                    :icon="Heroicon::OutlinedHandRaised"
                    :heading="__('volunteering.empty_'.$this->tab.'.heading')"
                    :description="__('volunteering.empty_'.$this->tab.'.description')"
                />
            @else
                <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($initiatives as $initiative)
                        <li wire:key="initiative-{{ $initiative->uuid }}">
                            @include('filament.volunteering.partials.initiative-card', [
                                'initiative' => $initiative,
                                'joined' => in_array($initiative->id, $joined, true),
                            ])
                        </li>
                    @endforeach
                </ul>
            @endif
        @endif
    </div>
</x-filament-panels::page>

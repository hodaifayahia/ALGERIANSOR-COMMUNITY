{{--
    The member's hours: date, hours, initiative (optional), session, status and review note; pending entries can be
    deleted on the initiative page. Expects $hours, $withInitiative and $deletable.
--}}
@php
    use App\Filament\Shared\Widgets\VolunteerHoursStat;
@endphp

<ul role="list" class="divide-y divide-gray-950/5 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
    @foreach ($hours as $hour)
        <li wire:key="hour-{{ $hour->uuid }}" class="flex flex-col gap-2 p-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex min-w-0 flex-col gap-1">
                <p class="text-sm font-medium text-gray-950 dark:text-white">
                    {{ __('volunteering.hours.line', ['hours' => VolunteerHoursStat::format((float) $hour->hours), 'date' => $hour->worked_on->isoFormat('LL')]) }}
                </p>
                @if ($withInitiative)
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $hour->initiative?->title ?? __('volunteering.hours.initiative_gone') }}</p>
                @endif
                @if ($hour->session?->title)
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('volunteering.hours.session', ['title' => $hour->session->title]) }}</p>
                @endif
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ $hour->description }}</p>
                @if (filled($hour->review_note))
                    <p class="text-xs text-danger-700 dark:text-danger-400">{{ __('volunteering.hours.note', ['note' => $hour->review_note]) }}</p>
                @endif
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <x-filament::badge :color="$hour->status->getColor()">{{ $hour->status->getLabel() }}</x-filament::badge>
                @if ($deletable && $hour->isPending())
                    {{ ($this->deleteHourAction)(['hour' => $hour->uuid]) }}
                @endif
            </div>
        </li>
    @endforeach
</ul>

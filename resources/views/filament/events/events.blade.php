{{--
    App\Filament\Shared\Pages\Events\Events (Phases 5-6 contract §8.1): tabs upcoming / mine / past, then one card per
    event (date, title, format and place, seats left, the member's registration) linking to ViewEvent. Owner: p6-events.
--}}
@php
    use App\Enums\EventFormat;
    use App\Enums\EventStatus;
    use App\Filament\Shared\Pages\Events\Events;
    use App\Filament\Shared\Pages\Events\ViewEvent;
    use Filament\Support\Icons\Heroicon;

    $events = $this->events();
    $registrations = $this->registrationsFor($events);
    $member = auth()->user();
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <x-filament::tabs :label="__('events.page.tabs_label')">
            @foreach (Events::TABS as $key)
                <x-filament::tabs.item :active="$this->tab === $key" wire:click="$set('tab', '{{ $key }}')">
                    {{ __('events.page.tabs.'.$key) }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        @if ($events->isEmpty())
            <x-asr.empty-state
                :icon="Heroicon::OutlinedCalendarDays"
                :heading="__('events.page.empty.'.$this->tab)"
                :description="__('events.page.empty_help')"
                color="accent"
            />
        @else
            <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($events as $event)
                    @php
                        $registration = $registrations->get($event->id);
                        $seatsLeft = $event->seatsLeft();
                    @endphp

                    <li wire:key="event-{{ $event->uuid }}">
                        <a
                            href="{{ ViewEvent::getUrl(['event' => $event->uuid]) }}"
                            class="flex h-full flex-col gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-gray-900 dark:ring-white/10"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                <time datetime="{{ $event->starts_at->toIso8601String() }}" class="text-sm font-semibold text-primary-700 dark:text-primary-300">
                                    {{ $event->starts_at->locale(app()->getLocale())->translatedFormat(__('events.formats.datetime')) }}
                                </time>

                                @if ($event->status !== EventStatus::Published)
                                    <x-filament::badge :color="$event->status->getColor()">{{ $event->status->getLabel() }}</x-filament::badge>
                                @endif

                                @if ($registration?->isActive())
                                    <x-filament::badge :color="$registration->status->getColor()">{{ $registration->status->getLabel() }}</x-filament::badge>
                                @elseif ($event->isOrganisedBy($member))
                                    <x-filament::badge color="info">{{ __('events.page.organiser_badge') }}</x-filament::badge>
                                @endif
                            </div>

                            <h3 class="text-base font-semibold text-gray-950 dark:text-white">{{ $event->title }}</h3>

                            <p class="flex items-center gap-1.5 text-sm text-gray-600 dark:text-gray-400">
                                <x-filament::icon :icon="$event->format->getIcon()" class="size-4 shrink-0" />
                                <span>{{ $event->format === EventFormat::Online ? $event->format->getLabel() : ($event->location ?? $event->format->getLabel()) }}</span>
                            </p>

                            <p class="mt-auto text-sm text-gray-600 dark:text-gray-400">
                                {{ $seatsLeft === null ? __('events.page.no_capacity') : __('events.page.seats_left', ['count' => $seatsLeft]) }}
                            </p>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-panels::page>

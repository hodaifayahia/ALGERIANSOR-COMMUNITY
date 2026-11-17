{{--
    App\Filament\Shared\Widgets\UpcomingEvents (Phases 5-6 contract §8.3): the member's next three events, with a link
    to the events page. Owner: p6-events.
--}}
@php
    use App\Filament\Shared\Pages\Events\Events;
    use App\Filament\Shared\Pages\Events\ViewEvent;
    use Filament\Support\Icons\Heroicon;

    $events = $this->events();
    $locale = app()->getLocale();
@endphp

<x-filament-widgets::widget>
    <x-filament::section :heading="__('events.widget.heading')" :icon="Heroicon::OutlinedCalendarDays">
        <x-slot name="afterHeader">
            <x-filament::link :href="Events::getUrl()" size="sm">{{ __('events.widget.all') }}</x-filament::link>
        </x-slot>

        @if ($events->isEmpty())
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('events.widget.empty') }}</p>
        @else
            <ul role="list" class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($events as $event)
                    <li wire:key="upcoming-{{ $event->uuid }}" class="flex items-center gap-3 py-2">
                        <time datetime="{{ $event->starts_at->toIso8601String() }}" class="w-28 shrink-0 text-sm font-semibold text-primary-700 dark:text-primary-300">
                            {{ $event->starts_at->locale($locale)->translatedFormat(__('events.formats.short')) }}
                        </time>
                        <a href="{{ ViewEvent::getUrl(['event' => $event->uuid]) }}" class="min-w-0 flex-1 truncate text-sm font-medium text-gray-950 hover:underline dark:text-white">
                            {{ $event->title }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

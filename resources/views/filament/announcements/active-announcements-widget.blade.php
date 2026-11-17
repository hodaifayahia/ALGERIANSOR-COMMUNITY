@php
    use App\Enums\AnnouncementPriority;
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-widgets::widget>
    <x-filament::section :icon="Heroicon::OutlinedMegaphone" icon-color="primary">
        <x-slot name="heading">{{ __('announcements.widget.heading') }}</x-slot>

        <x-slot name="afterHeader">
            @if ($allUrl !== '')
                <x-filament::link :href="$allUrl" size="sm">{{ __('announcements.actions.view_all') }}</x-filament::link>
            @endif
        </x-slot>

        @if ($items === [])
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('announcements.empty') }}</p>
        @else
            <ul class="divide-y divide-gray-100 dark:divide-white/5" role="list">
                @foreach ($items as $item)
                    @php($announcement = $item['announcement'])

                    <li class="py-3 first:pt-0 last:pb-0">
                        <a href="{{ $item['url'] }}" class="group flex flex-col gap-1 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500">
                            <span class="flex flex-wrap items-center gap-2">
                                @if ($announcement->priority !== AnnouncementPriority::Normal)
                                    <x-filament::badge :color="$announcement->priority->getColor()" size="sm">
                                        {{ $announcement->priority->getLabel() }}
                                    </x-filament::badge>
                                @endif

                                @if ($item['needsAck'])
                                    <x-filament::badge color="warning" size="sm">{{ __('announcements.needs_ack') }}</x-filament::badge>
                                @elseif ($item['unread'])
                                    <x-filament::badge color="info" size="sm">{{ __('announcements.unread') }}</x-filament::badge>
                                @endif
                            </span>

                            <span class="text-sm font-medium text-gray-950 group-hover:underline dark:text-white">{{ $announcement->title }}</span>

                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                {{ __('announcements.published_on', ['date' => ($announcement->publish_at ?? $announcement->created_at)?->translatedFormat('j F Y')]) }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>

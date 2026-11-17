@php
    use App\Enums\AnnouncementPriority;
    use App\Models\Announcement;
    use Filament\Support\Icons\Heroicon;

    $announcements = $this->announcements;
    $selected = $this->selected;
@endphp

<x-filament-panels::page>
    @if ($announcements->isEmpty() && $selected === null)
        <x-asr.empty-state
            :icon="Heroicon::OutlinedMegaphone"
            :heading="__('announcements.empty')"
            :description="__('announcements.empty_description')"
        />
    @else
        <div class="grid gap-6 lg:grid-cols-5">
            <section
                @class(['lg:col-span-2', 'hidden lg:block' => $selected !== null])
                aria-labelledby="announcements-list-heading"
            >
                <h2 id="announcements-list-heading" class="sr-only">{{ __('announcements.list_heading') }}</h2>

                <ul class="flex flex-col gap-2" role="list">
                    @foreach ($announcements as $announcement)
                        @php
                            $read = $announcement->reads->first();
                            $isOpen = $selected?->is($announcement) ?? false;
                            $needsAck = $announcement->requires_acknowledgement && $read?->acknowledged_at === null;
                        @endphp

                        <li wire:key="announcement-{{ $announcement->uuid }}">
                            <button
                                type="button"
                                wire:click="open(@js($announcement->uuid))"
                                @class([
                                    'w-full rounded-xl border p-4 text-start transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500',
                                    'border-primary-500 bg-primary-50 dark:border-primary-400 dark:bg-primary-400/10' => $isOpen,
                                    'border-gray-200 bg-white hover:bg-gray-50 dark:border-white/10 dark:bg-gray-900 dark:hover:bg-white/5' => ! $isOpen,
                                ])
                                @if ($isOpen) aria-current="true" @endif
                            >
                                <span class="flex flex-wrap items-center gap-2">
                                    @if ($announcement->priority !== AnnouncementPriority::Normal)
                                        <x-filament::badge :color="$announcement->priority->getColor()" :icon="$announcement->priority->getIcon()" size="sm">
                                            {{ $announcement->priority->getLabel() }}
                                        </x-filament::badge>
                                    @endif

                                    @if ($read === null)
                                        <x-filament::badge color="info" size="sm">{{ __('announcements.unread') }}</x-filament::badge>
                                    @endif

                                    @if ($needsAck)
                                        <x-filament::badge color="warning" size="sm">{{ __('announcements.needs_ack') }}</x-filament::badge>
                                    @endif
                                </span>

                                <span @class([
                                    'mt-2 block text-sm text-gray-950 dark:text-white',
                                    'font-semibold' => $read === null,
                                    'font-medium' => $read !== null,
                                ])>{{ $announcement->title }}</span>

                                <span class="mt-1 block text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('announcements.published_on', ['date' => ($announcement->publish_at ?? $announcement->created_at)?->translatedFormat('j F Y')]) }}
                                </span>
                            </button>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section
                @class(['lg:col-span-3', 'hidden lg:block' => $selected === null])
                aria-live="polite"
            >
                @if ($selected === null)
                    <x-filament::section>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('announcements.select_prompt') }}</p>
                    </x-filament::section>
                @else
                    @php
                        $read = $selected->reads->first();
                        $attachments = $selected->getMedia(Announcement::ATTACHMENTS_COLLECTION);
                    @endphp

                    <x-filament::section>
                        <x-slot name="heading">{{ $selected->title }}</x-slot>

                        <x-slot name="description">
                            {{ __('announcements.published_on', ['date' => ($selected->publish_at ?? $selected->created_at)?->translatedFormat('j F Y')]) }}
                            @if ($selected->expires_at !== null)
                                · {{ __('announcements.expires_on', ['date' => $selected->expires_at->translatedFormat('j F Y')]) }}
                            @endif
                        </x-slot>

                        <x-slot name="afterHeader">
                            <x-filament::button
                                color="gray"
                                size="sm"
                                class="lg:hidden"
                                wire:click="close"
                                :icon="__('filament-panels::layout.direction') === 'rtl' ? Heroicon::OutlinedArrowRight : Heroicon::OutlinedArrowLeft"
                            >
                                {{ __('announcements.actions.back') }}
                            </x-filament::button>
                        </x-slot>

                        <div class="flex flex-col gap-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-filament::badge :color="$selected->priority->getColor()" :icon="$selected->priority->getIcon()">
                                    {{ $selected->priority->getLabel() }}
                                </x-filament::badge>

                                @if ($selected->isNational())
                                    <x-filament::badge color="gray">{{ __('announcements.national') }}</x-filament::badge>
                                @endif
                            </div>

                            <div class="prose prose-sm max-w-none break-words dark:prose-invert">
                                {!! $selected->safeBody() !!}
                            </div>

                            @if ($attachments->isNotEmpty())
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-950 dark:text-white">{{ __('announcements.attachments') }}</h3>
                                    <ul class="mt-2 flex flex-col gap-1" role="list">
                                        @foreach ($attachments as $media)
                                            <li>
                                                <x-filament::link
                                                    :href="route('announcements.files.show', $media->uuid)"
                                                    :icon="Heroicon::OutlinedPaperClip"
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    {{ $media->file_name }}
                                                </x-filament::link>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            @if ($selected->requires_acknowledgement)
                                <div class="border-t border-gray-200 pt-4 dark:border-white/10">
                                    @if ($read?->acknowledged_at !== null)
                                        <p class="flex items-center gap-2 text-sm text-success-700 dark:text-success-400">
                                            <x-filament::icon :icon="Heroicon::OutlinedCheckCircle" class="h-5 w-5" />
                                            {{ __('announcements.acknowledged_on', ['date' => $read->acknowledged_at->translatedFormat('j F Y')]) }}
                                        </p>
                                    @else
                                        <x-filament::button
                                            wire:click="acknowledge(@js($selected->uuid))"
                                            :icon="Heroicon::OutlinedCheck"
                                        >
                                            {{ __('announcements.actions.acknowledge') }}
                                        </x-filament::button>
                                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ __('announcements.ack_help') }}</p>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </x-filament::section>
                @endif
            </section>
        </div>
    @endif
</x-filament-panels::page>

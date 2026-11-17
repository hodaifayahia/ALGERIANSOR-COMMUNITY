{{--
    App\Filament\Shared\Pages\Notifications\NotificationCenter (Phases 5-6 contract §8.1). Owner: p5-notifications.
    Read-state tabs, category filter, bulk actions and the paginated list of the member's notifications.
--}}
<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-filament::tabs :label="__('notifications.center.tabs_label')" contained>
                <x-filament::tabs.item :active="$filter === 'all'" wire:click="$set('filter', 'all')" wire:key="notifications-tab-all">
                    {{ __('notifications.center.tabs.all') }}
                </x-filament::tabs.item>
                <x-filament::tabs.item
                    :active="$filter === 'unread'"
                    :badge="$unreadCount > 0 ? $unreadCount : null"
                    wire:click="$set('filter', 'unread')"
                    wire:key="notifications-tab-unread"
                >
                    {{ __('notifications.center.tabs.unread') }}
                </x-filament::tabs.item>
            </x-filament::tabs>

            <div class="flex flex-wrap items-center gap-3">
                <label class="sr-only" for="notifications-category">{{ __('notifications.center.category_filter') }}</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="notifications-category" wire:model.live="category">
                        <option value="">{{ __('notifications.center.all_categories') }}</option>
                        @foreach ($categories as $categoryOption)
                            <option value="{{ $categoryOption->value }}">{{ $categoryOption->getLabel() }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>

                @if ($unreadCount > 0)
                    {{ $this->markAllReadAction }}
                @endif

                {{ $this->clearOldAction }}
            </div>
        </div>

        @if ($notifications->isEmpty())
            <x-filament::empty-state
                :heading="__('notifications.center.empty.heading')"
                :description="__('notifications.center.empty.description')"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedBellSlash"
            />
        @else
            <ul class="flex flex-col divide-y divide-gray-950/5 overflow-hidden rounded-xl bg-white ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
                @foreach ($notifications as $notification)
                    @php
                        $data = $notification->data;
                        $isUnread = $notification->read_at === null;
                        $itemCategory = \App\Enums\NotificationCategory::tryFrom((string) data_get($data, 'viewData.category'));
                        $url = \App\Filament\Shared\Pages\Notifications\NotificationCenter::actionUrl($notification);
                        $icon = data_get($data, 'icon');
                        $iconColor = match (data_get($data, 'status')) {
                            'success' => 'success',
                            'warning' => 'warning',
                            'danger' => 'danger',
                            'info' => 'info',
                            default => 'gray',
                        };
                    @endphp

                    <li
                        wire:key="notification-{{ $notification->getKey() }}"
                        @class([
                            'flex items-start gap-3 px-4 py-4',
                            'bg-primary-50/60 dark:bg-primary-500/5' => $isUnread,
                        ])
                    >
                        <x-filament::icon
                            :icon="is_string($icon) && $icon !== '' ? $icon : \Filament\Support\Icons\Heroicon::OutlinedBell"
                            @class([
                                'mt-0.5 size-6 shrink-0',
                                'text-success-600 dark:text-success-400' => $iconColor === 'success',
                                'text-warning-600 dark:text-warning-400' => $iconColor === 'warning',
                                'text-danger-600 dark:text-danger-400' => $iconColor === 'danger',
                                'text-info-600 dark:text-info-400' => $iconColor === 'info',
                                'text-gray-500 dark:text-gray-400' => $iconColor === 'gray',
                            ])
                        />

                        <div class="flex min-w-0 flex-1 flex-col gap-1">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($isUnread)
                                    <span class="size-2 shrink-0 rounded-full bg-primary-600" aria-hidden="true"></span>
                                    <span class="sr-only">{{ __('notifications.center.unread') }}</span>
                                @endif

                                <p @class(['text-sm text-gray-950 dark:text-white', 'font-semibold' => $isUnread])>
                                    {{ str((string) data_get($data, 'title'))->sanitizeHtml()->toHtmlString() }}
                                </p>
                            </div>

                            @if (filled(data_get($data, 'body')))
                                <div class="text-sm text-gray-600 dark:text-gray-300">
                                    {{ str((string) data_get($data, 'body'))->sanitizeHtml()->toHtmlString() }}
                                </div>
                            @endif

                            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <time datetime="{{ $notification->created_at?->toIso8601String() }}">
                                    {{ $notification->created_at?->diffForHumans() }}
                                </time>

                                @if ($itemCategory !== null)
                                    <x-filament::badge color="gray" size="sm" :icon="$itemCategory->getIcon()">
                                        {{ $itemCategory->getLabel() }}
                                    </x-filament::badge>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            @if ($url !== null)
                                <x-filament::button
                                    size="sm"
                                    color="gray"
                                    wire:click="open(@js($notification->getKey()))"
                                >
                                    {{ __('notifications.center.open') }}
                                </x-filament::button>
                            @endif

                            @if ($isUnread)
                                <x-filament::icon-button
                                    color="gray"
                                    :icon="\Filament\Support\Icons\Heroicon::OutlinedCheck"
                                    :label="__('notifications.center.mark_read')"
                                    :tooltip="__('notifications.center.mark_read')"
                                    wire:click="markRead(@js($notification->getKey()))"
                                />
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            <x-filament::pagination :paginator="$notifications" />
        @endif
    </div>
</x-filament-panels::page>

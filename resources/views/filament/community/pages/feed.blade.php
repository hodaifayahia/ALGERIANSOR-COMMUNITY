{{--
    App\Filament\Shared\Community\Pages\FeedPage (Phase 4 contract §8.1). Owner: p4-posts.
    Tabs, type filter, composer, the "new posts" indicator and the stream of post cards.
--}}
<x-filament-panels::page>
    @php
        $currentTab = $this->currentTab()->value;
    @endphp

    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <x-filament::tabs :label="__('posts.feed.tabs_label')" contained>
                @foreach ($this->feedTabs() as $value => $label)
                    <x-filament::tabs.item
                        :active="$currentTab === $value"
                        wire:click="$set('tab', @js($value))"
                        wire:key="feed-tab-{{ $value }}"
                    >
                        {{ $label }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>

            <div class="flex flex-wrap items-center gap-3">
                <label class="sr-only" for="community-feed-type">{{ __('posts.feed.type_filter') }}</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="community-feed-type" wire:model.live="postType">
                        <option value="">{{ __('posts.feed.all_types') }}</option>
                        @foreach (\App\Enums\PostType::cases() as $type)
                            <option value="{{ $type->value }}">{{ $type->getLabel() }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>

                {{ $this->createPostAction }}
            </div>
        </div>

        @include('filament.community.partials.new-posts-indicator')

        @include('filament.community.partials.post-list', [
            'emptyHeading' => __('posts.feed.empty.'.$currentTab.'.heading'),
            'emptyDescription' => __('posts.feed.empty.'.$currentTab.'.description'),
            'emptyActionUrl' => in_array($currentTab, ['latest', 'spaces'], true)
                ? app(\App\Support\Community\CommunityUrls::class)->spaces(filament()->auth()->user())
                : null,
        ])
    </div>
</x-filament-panels::page>

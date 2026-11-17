{{--
    Community partial "post-list" (Phase 4 contract §8.1), included with @include so $this is the page (HasPostStream).
    Owner: p4-posts. Optional: $emptyHeading, $emptyDescription, $emptyActionUrl.
--}}
<div class="flex flex-col gap-4" data-community-partial="post-list">
    @forelse ($this->postStream() as $post)
        @include('filament.community.partials.post-card', ['post' => $post, 'full' => false])
    @empty
        <x-asr.empty-state
            :icon="\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight"
            :heading="$emptyHeading ?? __('posts.feed.empty.latest.heading')"
            :description="$emptyDescription ?? __('posts.feed.empty.latest.description')"
        >
            @if (filled($emptyActionUrl ?? null))
                <x-filament::button tag="a" :href="$emptyActionUrl" color="gray" size="sm" :icon="\Filament\Support\Icons\Heroicon::OutlinedUserGroup">
                    {{ __('posts.feed.browse_spaces') }}
                </x-filament::button>
            @endif
        </x-asr.empty-state>
    @endforelse

    @if ($this->hasMorePosts())
        <div class="flex justify-center">
            <x-filament::button color="gray" wire:click="loadMore" wire:target="loadMore" :icon="\Filament\Support\Icons\Heroicon::OutlinedChevronDown">
                {{ __('posts.feed.load_more') }}
            </x-filament::button>
        </div>
    @endif
</div>

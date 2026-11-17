{{--
    Community partial "new-posts-indicator" (Phase 4 contract §8.1, ADR P4-F), included with @include so $this is the
    page (HasPostStream). Owner: p4-posts. While the tab is visible, a renderless call counts newer posts every
    `new_posts_poll_seconds`; the stream changes only when the member clicks.
--}}
@php
    $pollMilliseconds = max(10, (int) config('asr.community.new_posts_poll_seconds', 60)) * 1000;
@endphp

<div
    data-community-partial="new-posts-indicator"
    aria-live="polite"
    x-data="{
        count: 0,
        timer: null,
        async check() {
            if (document.visibilityState !== 'visible') {
                return
            }

            this.count = await $wire.newPostsCount()
        },
        init() {
            this.timer = setInterval(() => this.check(), {{ $pollMilliseconds }})
        },
        destroy() {
            clearInterval(this.timer)
        },
    }"
    x-on:visibilitychange.document="check()"
>
    <template x-if="count > 0">
        <div class="flex justify-center">
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-full bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-soft hover:bg-primary-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600"
                x-on:click="count = 0; $wire.showNewPosts()"
            >
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedArrowUp" class="size-4" />
                <span x-text="@js(__('posts.feed.new_posts', ['count' => '__COUNT__'])).replace('__COUNT__', count)"></span>
            </button>
        </div>
    </template>
</div>

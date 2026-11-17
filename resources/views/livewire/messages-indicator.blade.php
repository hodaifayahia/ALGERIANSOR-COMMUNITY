{{--
    App\Livewire\MessagesIndicator (Phase 9 contract §7.6.3): topbar link to the messages page with the number of
    conversations holding unread messages; polls every 30 s. Owner: p9-mobile.
--}}
<div wire:poll.30s class="flex items-center" data-test="messages-indicator">
    @if ($visible)
        <x-filament::icon-button
            tag="a"
            :href="$url"
            :icon="\Filament\Support\Icons\Heroicon::OutlinedChatBubbleOvalLeftEllipsis"
            :label="trans_choice('messaging.indicator.unread', $count, ['count' => $count])"
            :tooltip="trans_choice('messaging.indicator.unread', $count, ['count' => $count])"
            :badge="$count > 0 ? $count : null"
            color="gray"
            size="lg"
            class="[&_svg]:rtl:-scale-x-100"
        />
    @endif
</div>

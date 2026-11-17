{{--
    Messages page (Phases 5-6 contract §8.1). Owner: p5-messaging. Two columns (conversation list / thread); on small
    screens one column, the thread with a back button. Polled every 10 s while visible (ADR P56-C). Message bodies
    render only through Message::safeBody() (escaped, nl2br).
--}}
@php
    use App\Models\Message;
    use Filament\Support\Icons\Heroicon;

    $memberId = (int) $member->getKey();
@endphp

<x-filament-panels::page>
    <div wire:poll.10s.visible class="grid gap-4 lg:grid-cols-3">
        {{-- Conversation list --}}
        <section
            @class([
                'flex-col gap-3 lg:col-span-1 lg:flex',
                'hidden' => $conversation !== null,
                'flex' => $conversation === null,
            ])
            aria-label="{{ __('messaging.list.heading') }}"
        >
            <div class="flex items-center gap-2">
                <div class="min-w-0 flex-1">
                    <x-filament::input.wrapper :prefix-icon="Heroicon::OutlinedMagnifyingGlass">
                        <x-filament::input
                            type="search"
                            wire:model.live.debounce.500ms="search"
                            :placeholder="__('messaging.list.search')"
                            :aria-label="__('messaging.list.search')"
                        />
                    </x-filament::input.wrapper>
                </div>
                {{ $this->newConversationAction }}
            </div>

            <x-filament::section compact class="overflow-hidden">
                @forelse ($conversations as $item)
                    @php
                        $latest = $item->latestMessage;
                        $myRow = $item->participantFor($member);
                        $showLatest = $latest !== null && $latest->getKey() > (int) $myRow?->cleared_before_id;
                        $unread = (int) $item->unread_count;
                    @endphp
                    <button
                        type="button"
                        wire:key="conversation-{{ $item->uuid }}"
                        wire:click="openConversation('{{ $item->uuid }}')"
                        @class([
                            'flex w-full items-start gap-3 rounded-lg px-3 py-2 text-start transition hover:bg-gray-50 dark:hover:bg-white/5',
                            'bg-primary-50 dark:bg-primary-500/10' => $conversation?->is($item),
                        ])
                    >
                        <x-filament::icon
                            :icon="$item->isGroup() ? Heroicon::OutlinedUserGroup : Heroicon::OutlinedUser"
                            class="mt-1 h-5 w-5 shrink-0 text-gray-400"
                        />
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center gap-2">
                                <span @class(['truncate text-sm', 'font-semibold text-gray-950 dark:text-white' => $unread > 0, 'font-medium text-gray-700 dark:text-gray-200' => $unread === 0])>
                                    {{ $item->displayTitleFor($member) }}
                                </span>
                                @if ($unread > 0)
                                    <x-filament::badge size="sm" color="primary" class="ms-auto">
                                        <span class="sr-only">{{ __('messaging.list.unread') }}</span>
                                        {{ $unread }}
                                    </x-filament::badge>
                                @endif
                            </span>
                            <span class="block truncate text-xs text-gray-500 dark:text-gray-400">
                                @if ($showLatest)
                                    {{ $latest->excerpt(60) ?: __('messaging.thread.attachment_only') }}
                                @else
                                    {{ __('messaging.list.no_messages') }}
                                @endif
                            </span>
                        </span>
                    </button>
                @empty
                    <x-asr.empty-state
                        :icon="Heroicon::OutlinedChatBubbleOvalLeftEllipsis"
                        :heading="__('messaging.list.empty_heading')"
                        :description="__('messaging.list.empty_description')"
                    />
                @endforelse
            </x-filament::section>
        </section>

        {{-- Thread --}}
        <section
            @class([
                'flex-col gap-3 lg:col-span-2 lg:flex',
                'flex' => $conversation !== null,
                'hidden' => $conversation === null,
            ])
            aria-label="{{ __('messaging.thread.heading') }}"
        >
            @if ($conversation === null)
                <x-filament::section>
                    <x-asr.empty-state
                        :icon="Heroicon::OutlinedChatBubbleLeftRight"
                        :heading="__('messaging.thread.none_heading')"
                        :description="__('messaging.thread.none_description')"
                    />
                </x-filament::section>
            @else
                <x-filament::section compact>
                    <div class="flex items-center gap-2">
                        <x-filament::icon-button
                            :icon="Heroicon::OutlinedArrowRight"
                            class="lg:hidden ltr:rotate-180"
                            color="gray"
                            wire:click="closeConversation"
                            :label="__('messaging.thread.back')"
                        />
                        <div class="min-w-0 flex-1">
                            <h2 class="truncate text-base font-semibold text-gray-950 dark:text-white">
                                {{ $conversation->displayTitleFor($member) }}
                            </h2>
                            @if ($conversation->isGroup())
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('messaging.thread.participants', ['count' => $conversation->participants->count()]) }}
                                </p>
                            @endif
                        </div>
                        <x-filament-actions::group
                            :actions="[
                                $this->renameConversationAction,
                                $this->addParticipantsAction,
                                $this->clearConversationAction,
                                $this->blockMemberAction,
                                $this->unblockMemberAction,
                                $this->leaveConversationAction,
                            ]"
                            :icon="Heroicon::OutlinedEllipsisVertical"
                            :label="__('messaging.thread.menu')"
                            :tooltip="__('messaging.thread.menu')"
                            icon-button
                            color="gray"
                        />
                    </div>

                    @if ($conversation->isGroup())
                        <details class="mt-2 text-sm">
                            <summary class="cursor-pointer text-gray-600 dark:text-gray-300">{{ __('messaging.thread.show_participants') }}</summary>
                            <ul class="mt-2 divide-y divide-gray-100 dark:divide-white/10">
                                @foreach ($conversation->participants as $participant)
                                    <li class="flex items-center gap-2 py-1" wire:key="participant-{{ $participant->id }}">
                                        <span class="min-w-0 flex-1 truncate">{{ $participant->user?->display_name ?? __('messaging.unknown_member') }}</span>
                                        @if ($participant->is_admin)
                                            <x-filament::badge size="sm" color="gray">{{ __('messaging.thread.group_admin') }}</x-filament::badge>
                                        @endif
                                        @if ($canManage && $participant->user_id !== $memberId && $participant->user !== null)
                                            {{ ($this->removeParticipantAction)(['user' => $participant->user->uuid]) }}
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @endif
                </x-filament::section>

                <x-filament::section compact>
                    <div class="flex flex-col gap-3" aria-live="polite">
                        @if ($hasOlder)
                            <div class="text-center">
                                <x-filament::link tag="button" wire:click="loadOlder" size="sm">{{ __('messaging.thread.load_older') }}</x-filament::link>
                            </div>
                        @endif

                        @forelse ($messages as $message)
                            @php
                                $mine = $message->user_id === $memberId;
                                $attachments = $message->trashed() ? collect() : $message->getMedia(Message::ATTACHMENTS_COLLECTION);
                            @endphp
                            <article
                                wire:key="message-{{ $message->uuid }}"
                                @class(['flex gap-2', 'flex-row-reverse' => $mine])
                            >
                                <div @class([
                                    'max-w-[85%] rounded-xl px-3 py-2 text-sm',
                                    'bg-primary-50 text-gray-900 dark:bg-primary-500/15 dark:text-white' => $mine && ! $message->trashed(),
                                    'bg-gray-100 text-gray-900 dark:bg-white/5 dark:text-white' => ! $mine && ! $message->trashed(),
                                    'border border-dashed border-gray-300 text-gray-500 italic dark:border-white/20 dark:text-gray-400' => $message->trashed(),
                                ])>
                                    @unless ($mine)
                                        <p class="mb-1 text-xs font-semibold text-gray-600 dark:text-gray-300">
                                            {{ $message->sender?->display_name ?? __('messaging.unknown_member') }}
                                        </p>
                                    @endunless

                                    @if (filled($message->body) || $message->trashed())
                                        <div class="break-words">{!! $message->safeBody() !!}</div>
                                    @endif

                                    @if ($attachments->isNotEmpty())
                                        <ul class="mt-2 flex flex-col gap-1">
                                            @foreach ($attachments as $file)
                                                <li>
                                                    <x-filament::link
                                                        :href="route('messaging.files.show', $file->uuid)"
                                                        :icon="Heroicon::OutlinedPaperClip"
                                                        target="_blank"
                                                        rel="noopener"
                                                        size="sm"
                                                    >
                                                        {{ $file->file_name }}
                                                    </x-filament::link>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif

                                    <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                        <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->isoFormat('LLL') }}</time>
                                        @if ($message->edited_at !== null && ! $message->trashed())
                                            <span aria-hidden="true">·</span>
                                            <span>{{ __('messaging.thread.edited') }}</span>
                                        @endif
                                    </p>
                                </div>

                                <div class="shrink-0 self-center">
                                    <x-filament-actions::group
                                        :actions="[
                                            ($this->editMessageAction)(['message' => $message->uuid]),
                                            ($this->reportMessageAction)(['message' => $message->uuid]),
                                            ($this->deleteForMeAction)(['message' => $message->uuid]),
                                            ($this->deleteForEveryoneAction)(['message' => $message->uuid]),
                                        ]"
                                        :icon="Heroicon::OutlinedEllipsisVertical"
                                        :label="__('messaging.thread.message_menu')"
                                        :tooltip="__('messaging.thread.message_menu')"
                                        icon-button
                                        color="gray"
                                        size="sm"
                                    />
                                </div>
                            </article>
                        @empty
                            <p class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">{{ __('messaging.thread.empty') }}</p>
                        @endforelse
                    </div>
                </x-filament::section>

                @if ($canSend)
                    <form wire:submit="send" class="flex flex-col gap-2">
                        {{ $this->composerForm }}
                        <div class="flex justify-end">
                            <x-filament::button type="submit" :icon="Heroicon::OutlinedPaperAirplane" class="[&_svg]:rtl:-scale-x-100">
                                {{ __('messaging.composer.send') }}
                            </x-filament::button>
                        </div>
                    </form>
                @else
                    <div role="status" class="rounded-lg border border-warning-300 bg-warning-50 px-4 py-3 text-sm text-warning-800 dark:border-warning-500/30 dark:bg-warning-500/10 dark:text-warning-300">
                        {{ __('messaging.thread.cannot_send') }}
                    </div>
                @endif
            @endif
        </section>
    </div>
</x-filament-panels::page>

{{--
    Community partial "comment" (Phase 4 contract §8.1), included by comment-thread so $this is the post page.
    Owner: p4-comments. Expects $comment (with author, reaction counts, the member's reaction and, for top-level
    comments, `replies`), $isBest and $reactionTypes. Bodies render only through safeBody().
--}}
@php
    $author = $comment->author;
    $member = filament()->auth()->user();
    $myReaction = $comment->relationLoaded('reactions') ? $comment->reactions->first()?->type : null;
    $canReact = $member?->can('react', $comment) ?? false;
    $replies = $comment->relationLoaded('replies') ? $comment->replies : collect();
    $moderationArguments = $this->moderationArguments($comment);
    $commentArguments = ['comment' => $comment->uuid];
@endphp

<article
    id="comment-{{ $comment->uuid }}"
    @class([
        'flex scroll-mt-24 flex-col gap-3 rounded-card border bg-white p-4 shadow-soft dark:bg-gray-900',
        'border-success-300 ring-1 ring-success-200 dark:border-success-500/40 dark:ring-success-500/20' => $isBest,
        'border-gray-200/80 dark:border-white/10' => ! $isBest,
        'ms-6 sm:ms-10 border-dashed shadow-none' => $comment->isReply(),
    ])
    aria-labelledby="comment-{{ $comment->uuid }}-author"
>
    <header class="flex items-start gap-3">
        @if ($author !== null)
            <x-filament::avatar :src="filament()->getUserAvatarUrl($author)" alt="" size="md" />
        @endif

        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
            <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                <span id="comment-{{ $comment->uuid }}-author" class="text-sm font-semibold text-gray-950 dark:text-white">
                    {{ $author?->display_name ?? __('community.common.deleted_member') }}
                </span>

                @if ($isBest)
                    <x-filament::badge color="success" :icon="\Filament\Support\Icons\Heroicon::OutlinedCheckBadge">
                        {{ __('comments.best_answer') }}
                    </x-filament::badge>
                @endif

                @if ($comment->isHidden())
                    <x-filament::badge color="warning" :icon="\Filament\Support\Icons\Heroicon::OutlinedEyeSlash">
                        {{ __('comments.hidden_badge') }}
                    </x-filament::badge>
                @endif
            </div>

            <p class="text-xs text-gray-500 dark:text-gray-400">
                <a href="#comment-{{ $comment->uuid }}" class="hover:underline">
                    <time datetime="{{ $comment->created_at?->toIso8601String() }}">{{ $comment->created_at?->diffForHumans() }}</time>
                </a>
                @if ($comment->edited_at !== null)
                    <span aria-hidden="true">·</span>
                    <span>{{ __('community.common.edited') }}</span>
                @endif
            </p>
        </div>

        <div class="flex shrink-0 items-center gap-1">
            <x-filament-actions::group
                :actions="[
                    ($this->markBestAnswerAction)($commentArguments),
                    ($this->clearBestAnswerAction)($commentArguments),
                    ($this->editCommentAction)($commentArguments),
                    ($this->deleteCommentAction)($commentArguments),
                    ($this->reportAction)($moderationArguments),
                    ($this->hideContentAction)($moderationArguments),
                    ($this->unhideContentAction)($moderationArguments),
                    ($this->removeContentAction)($moderationArguments),
                ]"
                :icon="\Filament\Support\Icons\Heroicon::OutlinedEllipsisVertical"
                :label="__('comments.actions.more')"
                :tooltip="__('comments.actions.more')"
                icon-button
                color="gray"
                size="sm"
            />
        </div>
    </header>

    @if ($comment->isHidden())
        <p class="rounded-lg bg-warning-50 px-3 py-2 text-xs text-warning-800 dark:bg-warning-500/10 dark:text-warning-300">
            {{ __('comments.hidden_notice') }}
        </p>
    @endif

    <div class="prose prose-sm max-w-none break-words text-gray-800 dark:prose-invert dark:text-gray-200">
        {!! $comment->safeBody() !!}
    </div>

    <footer class="flex flex-wrap items-center gap-2">
        <div class="flex flex-wrap items-center gap-1" role="group" aria-label="{{ __('comments.reactions_label') }}">
            @foreach ($reactionTypes as $type)
                @php($count = (int) $comment->getAttribute($type->value.'_reactions_count'))

                @if ($canReact)
                    <button
                        type="button"
                        wire:click="react('{{ $comment->uuid }}', '{{ $type->value }}', 'comment')"
                        aria-pressed="{{ $myReaction === $type ? 'true' : 'false' }}"
                        title="{{ $type->getLabel() }}"
                        @class([
                            'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-xs transition',
                            'border-primary-300 bg-primary-50 text-primary-700 dark:border-primary-400/40 dark:bg-primary-400/10 dark:text-primary-300' => $myReaction === $type,
                            'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-400 dark:hover:bg-white/5' => $myReaction !== $type,
                        ])
                    >
                        <x-filament::icon :icon="$type->getIcon()" class="size-4" />
                        <span class="sr-only">{{ $type->getLabel() }}</span>
                        @if ($count > 0)
                            <span>{{ $count }}</span>
                        @endif
                    </button>
                @elseif ($count > 0)
                    <span class="inline-flex items-center gap-1 rounded-full border border-gray-200 px-2 py-0.5 text-xs text-gray-600 dark:border-white/10 dark:text-gray-400" title="{{ $type->getLabel() }}">
                        <x-filament::icon :icon="$type->getIcon()" class="size-4" />
                        <span class="sr-only">{{ $type->getLabel() }}</span>
                        <span>{{ $count }}</span>
                    </span>
                @endif
            @endforeach
        </div>

        {{ ($this->replyAction)($commentArguments) }}
    </footer>

    @if ($replies->isNotEmpty())
        <ol class="flex flex-col gap-3" aria-label="{{ __('comments.replies_label') }}">
            @foreach ($replies as $reply)
                <li wire:key="comment-{{ $reply->uuid }}">
                    @include('filament.community.partials.comment', ['comment' => $reply, 'isBest' => false])
                </li>
            @endforeach
        </ol>
    @endif
</article>

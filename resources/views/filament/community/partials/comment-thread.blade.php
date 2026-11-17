{{--
    Community partial "comment-thread" (Phase 4 contract §8.1), included by the post page so $this is the page.
    Owner: p4-comments. Expects $bestAnswer (?Comment), $comments (top-level comments with their `replies`),
    $commentsCount, $canComment, $composerNotice and $reactionTypes from PostPage::getViewData().
--}}
<section id="comments" aria-labelledby="comments-heading" class="flex flex-col gap-4">
    <h2 id="comments-heading" class="text-base font-semibold text-gray-950 dark:text-white">
        {{ __('comments.count', ['count' => $commentsCount]) }}
    </h2>

    @if ($canComment)
        <form
            wire:submit="addComment"
            class="flex flex-col gap-3 rounded-card border border-gray-200/80 bg-white p-4 shadow-soft dark:border-white/10 dark:bg-gray-900"
            aria-label="{{ __('comments.composer.label') }}"
        >
            {{ $this->commentForm }}

            <div class="flex justify-end">
                <x-filament::button
                    type="submit"
                    :icon="\Filament\Support\Icons\Heroicon::OutlinedPaperAirplane"
                    class="[&_svg]:rtl:-scale-x-100"
                    wire:target="addComment"
                >
                    {{ __('comments.actions.send') }}
                </x-filament::button>
            </div>
        </form>
    @elseif (filled($composerNotice))
        <p class="rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700 dark:border-white/10 dark:bg-white/5 dark:text-gray-300">
            {{ $composerNotice }}
        </p>
    @endif

    @if ($bestAnswer === null && $comments->isEmpty())
        <x-asr.empty-state
            :icon="\Filament\Support\Icons\Heroicon::OutlinedChatBubbleLeftRight"
            :heading="__('comments.empty.heading')"
            :description="$canComment ? __('comments.empty.description') : null"
        />
    @else
        <ol class="flex flex-col gap-3" aria-label="{{ __('comments.heading') }}">
            @if ($bestAnswer !== null)
                <li wire:key="comment-{{ $bestAnswer->uuid }}">
                    @include('filament.community.partials.comment', ['comment' => $bestAnswer, 'isBest' => true])
                </li>
            @endif

            @foreach ($comments as $comment)
                <li wire:key="comment-{{ $comment->uuid }}">
                    @include('filament.community.partials.comment', ['comment' => $comment, 'isBest' => false])
                </li>
            @endforeach
        </ol>
    @endif
</section>

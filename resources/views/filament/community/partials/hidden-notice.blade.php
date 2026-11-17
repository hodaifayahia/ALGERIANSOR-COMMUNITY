{{--
    Community partial "hidden-notice" (Phase 4 contract §8.1, §10), included with @include so $this is the page.
    Owner: p4-moderation.

    Usage: @include('filament.community.partials.hidden-notice', ['target' => $post])  (or a Comment; `model` is
    accepted as an alias of `target`).
    Hidden items reach only their author and the space's moderators (the page already filters the others out): the
    author reads that the item is hidden pending review, moderators read why it is hidden and get "Unhide".
--}}
@php
    $hiddenTarget = $target ?? $model ?? $comment ?? $post ?? null;
    $hiddenIsShown = ($hiddenTarget instanceof \App\Models\Post || $hiddenTarget instanceof \App\Models\Comment) && $hiddenTarget->isHidden();
    $hiddenUnhideAction = null;
    $hiddenMessageKey = null;

    if ($hiddenIsShown) {
        $hiddenUnhideAction = ($this->unhideContentAction)($this->moderationArguments($hiddenTarget));
        $hiddenCanUnhide = $hiddenUnhideAction->isVisible();
        $hiddenKind = $hiddenTarget instanceof \App\Models\Comment ? 'comment' : 'post';

        $hiddenMessageKey = match (true) {
            $hiddenCanUnhide && $hiddenTarget->hidden_by === null => "moderation.notice.{$hiddenKind}.automatic",
            $hiddenCanUnhide => "moderation.notice.{$hiddenKind}.manual",
            default => "moderation.notice.{$hiddenKind}.author",
        };

        if (! $hiddenCanUnhide) {
            $hiddenUnhideAction = null;
        }
    }
@endphp
<div data-community-partial="hidden-notice">
    @if ($hiddenIsShown)
        <div
            role="status"
            class="flex flex-wrap items-center gap-x-3 gap-y-2 rounded-lg border border-warning-300 bg-warning-50 px-3 py-2 text-sm text-warning-800 dark:border-warning-500/40 dark:bg-warning-500/10 dark:text-warning-300"
        >
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedEyeSlash" class="size-5 shrink-0" />

            <p class="min-w-0 flex-1 text-start">{{ __($hiddenMessageKey) }}</p>

            @if ($hiddenUnhideAction)
                <div class="shrink-0">{{ $hiddenUnhideAction }}</div>
            @endif
        </div>
    @endif
</div>

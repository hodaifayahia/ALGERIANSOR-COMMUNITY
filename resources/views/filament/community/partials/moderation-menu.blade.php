{{--
    Community partial "moderation-menu" (Phase 4 contract §8.1, §10), included with @include so $this is the page.
    Owner: p4-moderation.

    Usage: @include('filament.community.partials.moderation-menu', ['target' => $post])  (or a Comment; `model` is
    accepted as an alias of `target`).
    A "more" menu with the actions the member may use on the item: report (members), hide and remove (the space's
    owner and moderators). Nothing is rendered when no action applies. Unhide lives in the hidden-notice partial.
--}}
@php
    $moderationTarget = $target ?? $model ?? $comment ?? $post ?? null;
    $moderationActions = [];

    if ($moderationTarget instanceof \App\Models\Post || $moderationTarget instanceof \App\Models\Comment) {
        $moderationArguments = $this->moderationArguments($moderationTarget);

        foreach ([$this->reportAction, $this->hideContentAction, $this->removeContentAction] as $moderationAction) {
            $moderationAction = $moderationAction($moderationArguments);

            if ($moderationAction->isVisible()) {
                $moderationActions[] = $moderationAction;
            }
        }
    }
@endphp
<div class="shrink-0" data-community-partial="moderation-menu">
    @if ($moderationActions !== [])
        {{
            \Filament\Actions\ActionGroup::make($moderationActions)
                ->label(__('moderation.menu.label'))
                ->tooltip(__('moderation.menu.label'))
                ->icon(\Filament\Support\Icons\Heroicon::EllipsisVertical)
                ->iconButton()
                ->color('gray')
                ->dropdownPlacement('bottom-end')
        }}
    @endif
</div>

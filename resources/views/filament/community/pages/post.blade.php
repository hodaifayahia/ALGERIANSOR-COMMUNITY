{{--
    App\Filament\Shared\Community\Pages\PostPage (Phase 4 contract §8.1). Owner: p4-comments.
    The full post card (p4-posts), then the comment thread: composer, best answer first, then top-level comments with
    their replies, each with the anchor #comment-{uuid}.
--}}
<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        @include('filament.community.partials.post-card', ['post' => $post, 'full' => true])

        @include('filament.community.partials.comment-thread')
    </div>
</x-filament-panels::page>

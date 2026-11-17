{{--
    Community partial "post-card" (Phase 4 contract §8.1), included with @include so $this is the page
    (InteractsWithPostCards). Owner: p4-posts.

    @include('filament.community.partials.post-card', ['post' => $post, 'full' => false])

    $post should come from FeedQuery::withCardData() (counts, the viewer's reaction, votes and bookmark); $full shows
    the whole body (post page) instead of a clamped one. The body renders only through safeBody().
--}}
@php
    use App\Enums\PostType;
    use App\Enums\ReactionType;
    use App\Support\Community\CommunityAccess;
    use App\Support\Community\CommunityUrls;
    use Filament\Support\Icons\Heroicon;

    $member = filament()->auth()->user();
    $full = (bool) ($full ?? false);
    $author = $post->author;
    $space = $post->space;
    $postUrl = app(CommunityUrls::class)->post($post, $member);
    $spaceUrl = $space !== null ? app(CommunityUrls::class)->space($space, $member) : null;
    $canModerate = $space !== null && $member->can('pin', $post);
    $canEdit = $member->can('update', $post);
    $canDelete = $member->can('delete', $post);
    $attachments = $post->getMedia(\App\Models\Post::ATTACHMENTS_COLLECTION);
    $reactionCounts = [];

    foreach (ReactionType::cases() as $reactionType) {
        $reactionCounts[$reactionType->value] = (int) ($post->getAttribute('reactions_'.$reactionType->value.'_count') ?? 0);
    }

    $commentsCount = (int) ($post->getAttribute('visible_comments_count') ?? 0);
    $bookmarked = (bool) $post->getAttribute('viewer_bookmarked');
    $headingId = 'post-'.$post->uuid.'-heading';
@endphp

<article
    id="post-{{ $post->uuid }}"
    wire:key="post-card-{{ $post->uuid }}"
    data-community-partial="post-card"
    @if (filled($post->title)) aria-labelledby="{{ $headingId }}" @endif
    @class([
        'flex flex-col gap-4 rounded-card border bg-white p-4 shadow-soft sm:p-6 dark:bg-gray-900',
        'border-gray-200/80 dark:border-white/10' => ! $post->isPinned(),
        'border-primary-300 dark:border-primary-400/40' => $post->isPinned(),
    ])
>
    <header class="flex items-start gap-3">
        @if ($author !== null)
            <x-filament::avatar :src="filament()->getUserAvatarUrl($author)" :alt="$author->display_name" size="md" class="shrink-0" />
        @endif

        <div class="flex min-w-0 flex-1 flex-col gap-0.5">
            <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">
                {{ $author?->display_name ?? __('community.common.deleted_member') }}
            </p>
            <p class="flex flex-wrap items-center gap-x-2 text-xs text-gray-500 dark:text-gray-400">
                @if ($space !== null)
                    @if ($spaceUrl !== null)
                        <a href="{{ $spaceUrl }}" class="font-medium text-primary-700 hover:underline dark:text-primary-300">{{ $space->name }}</a>
                    @else
                        <span>{{ $space->name }}</span>
                    @endif
                    <span aria-hidden="true">·</span>
                @endif
                <time datetime="{{ $post->created_at?->toIso8601String() }}" title="{{ $post->created_at?->isoFormat('LLL') }}">
                    {{ $post->created_at?->diffForHumans() }}
                </time>
                @if ($post->edited_at !== null)
                    <span aria-hidden="true">·</span>
                    <span>{{ __('community.common.edited') }}</span>
                @endif
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center justify-end gap-2">
            @if ($post->isPinned())
                <x-filament::badge color="primary" :icon="Heroicon::OutlinedMapPin">{{ __('posts.card.pinned') }}</x-filament::badge>
            @endif
            <x-filament::badge :color="$post->type->getColor()" :icon="$post->type->getIcon()">{{ $post->type->getLabel() }}</x-filament::badge>
        </div>
    </header>

    @if ($post->isHidden())
        @include('filament.community.partials.hidden-notice', ['type' => 'post', 'id' => $post->uuid, 'model' => $post])
    @endif

    <div class="flex flex-col gap-3">
        @if (filled($post->title))
            <h3 id="{{ $headingId }}" class="text-base font-semibold text-gray-950 dark:text-white">
                @if (! $full && $postUrl !== null)
                    <a href="{{ $postUrl }}" class="hover:underline">{{ $post->title }}</a>
                @else
                    {{ $post->title }}
                @endif
            </h3>
        @endif

        @if (filled($post->body))
            <div @class([
                'prose prose-sm max-w-none break-words text-gray-800 dark:prose-invert dark:text-gray-200',
                'line-clamp-6' => ! $full,
            ])>
                {!! $post->safeBody() !!}
            </div>

            @if ($full)
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('community.common.reading_minutes', ['minutes' => $post->readingMinutes()]) }}</p>
            @endif
        @endif

        @if ($post->type === PostType::Resource && filled($post->link_url))
            <a
                href="{{ $post->link_url }}"
                target="_blank"
                rel="nofollow ugc noopener noreferrer"
                class="inline-flex max-w-full items-center gap-2 self-start rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-primary-700 hover:bg-gray-50 dark:border-white/10 dark:text-primary-300 dark:hover:bg-white/5"
            >
                <x-filament::icon :icon="Heroicon::OutlinedArrowTopRightOnSquare" class="size-4 shrink-0 rtl:-scale-x-100" />
                <span class="truncate" dir="ltr">{{ parse_url($post->link_url, PHP_URL_HOST) ?: $post->link_url }}</span>
                <span class="sr-only">{{ __('posts.card.open_link') }}</span>
            </a>
        @endif

        @if ($attachments->isNotEmpty())
            <div class="flex flex-col gap-2">
                <p class="text-xs font-semibold text-gray-600 dark:text-gray-400">{{ __('posts.card.attachments') }}</p>
                <ul class="flex flex-wrap gap-2">
                    @foreach ($attachments as $attachment)
                        <li>
                            <a
                                href="{{ route('community.files.show', ['media' => $attachment->uuid]) }}"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50 dark:border-white/10 dark:text-gray-200 dark:hover:bg-white/5"
                                aria-label="{{ __('posts.card.download', ['name' => $attachment->file_name]) }}"
                            >
                                <x-filament::icon :icon="Heroicon::OutlinedPaperClip" class="size-4 shrink-0" />
                                <span class="max-w-48 truncate" dir="auto">{{ $attachment->file_name }}</span>
                                <span class="text-xs text-gray-500 dark:text-gray-400" dir="ltr">{{ $attachment->human_readable_size }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($post->type === PostType::Poll)
            @include('filament.community.partials.poll', ['post' => $post])
        @endif
    </div>

    <footer class="flex flex-wrap items-center gap-3 border-t border-gray-100 pt-3 dark:border-white/5">
        @include('filament.community.partials.reaction-bar', [
            'target' => 'post',
            'uuid' => $post->uuid,
            'counts' => $reactionCounts,
            'current' => $post->getAttribute('viewer_reaction'),
            'canReact' => $member->can('react', $post),
        ])

        <div class="ms-auto flex flex-wrap items-center gap-2">
            @if ($postUrl !== null)
                <a href="{{ $postUrl }}#comments" class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-sm text-gray-600 hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-white/5">
                    <x-filament::icon :icon="Heroicon::OutlinedChatBubbleOvalLeft" class="size-4" />
                    <span>{{ __('posts.card.comments', ['count' => $commentsCount]) }}</span>
                </a>
            @endif

            @if ($post->commentsClosed())
                <x-filament::badge color="gray" :icon="Heroicon::OutlinedLockClosed">{{ __('posts.card.comments_closed') }}</x-filament::badge>
            @endif

            <x-filament::icon-button
                :icon="$bookmarked ? Heroicon::Bookmark : Heroicon::OutlinedBookmark"
                :color="$bookmarked ? 'primary' : 'gray'"
                :label="$bookmarked ? __('posts.actions.unsave') : __('posts.actions.save')"
                :tooltip="$bookmarked ? __('posts.actions.unsave') : __('posts.actions.save')"
                aria-pressed="{{ $bookmarked ? 'true' : 'false' }}"
                wire:click="toggleBookmark(@js($post->uuid))"
            />

            @if ($canModerate || $canEdit || $canDelete)
                <x-filament::dropdown placement="bottom-end">
                    <x-slot name="trigger">
                        <x-filament::icon-button :icon="Heroicon::OutlinedEllipsisVertical" color="gray" :label="__('posts.actions.more')" />
                    </x-slot>

                    <x-filament::dropdown.list>
                        @if ($canModerate)
                            <x-filament::dropdown.list.item :icon="Heroicon::OutlinedMapPin" wire:click="togglePin(@js($post->uuid))">
                                {{ $post->isPinned() ? __('posts.actions.unpin') : __('posts.actions.pin') }}
                            </x-filament::dropdown.list.item>
                            <x-filament::dropdown.list.item :icon="$post->commentsClosed() ? Heroicon::OutlinedLockOpen : Heroicon::OutlinedLockClosed" wire:click="toggleComments(@js($post->uuid))">
                                {{ $post->commentsClosed() ? __('posts.actions.open_comments') : __('posts.actions.close_comments') }}
                            </x-filament::dropdown.list.item>
                        @endif
                    </x-filament::dropdown.list>

                    @if ($canEdit || $canDelete)
                        <div class="flex flex-col items-start gap-2 px-3 py-2">
                            @if ($canEdit)
                                {{ ($this->editPostAction)(['post' => $post->uuid]) }}
                            @endif
                            @if ($canDelete)
                                {{ ($this->deletePostAction)(['post' => $post->uuid]) }}
                            @endif
                        </div>
                    @endif
                </x-filament::dropdown>
            @endif

            @include('filament.community.partials.moderation-menu', ['type' => 'post', 'id' => $post->uuid, 'model' => $post])
        </div>
    </footer>
</article>

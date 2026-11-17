{{--
    Community partial "reaction-bar" (Phase 4 contract §8.1), included with @include so $this is the page
    (InteractsWithPostCards::react). Owner: p4-posts. Used for posts and comments:

    @include('filament.community.partials.reaction-bar', [
        'target' => 'post' | 'comment',
        'uuid' => $model->uuid,
        'counts' => ['like' => 3, …],      // per ReactionType value (missing = 0)
        'current' => 'like' | null,        // the viewer's reaction
        'canReact' => true,
    ])
--}}
@php
    use App\Enums\ReactionType;

    $target = ($target ?? 'post') === 'comment' ? 'comment' : 'post';
    $counts = $counts ?? [];
    $current = $current ?? null;
    $current = $current instanceof ReactionType ? $current->value : $current;
    $canReact = (bool) ($canReact ?? false);
@endphp

<div class="flex flex-wrap items-center gap-1" role="group" aria-label="{{ __('posts.reactions.label') }}" data-community-partial="reaction-bar">
    @foreach (ReactionType::cases() as $reaction)
        @php
            $count = (int) ($counts[$reaction->value] ?? 0);
            $active = $current === $reaction->value;
        @endphp

        @if ($canReact || $count > 0)
            <button
                type="button"
                @if ($canReact)
                    wire:click="react(@js($uuid), @js($reaction->value), @js($target))"
                    wire:loading.attr="disabled"
                @else
                    disabled
                @endif
                aria-pressed="{{ $active ? 'true' : 'false' }}"
                title="{{ $reaction->getLabel() }}"
                @class([
                    'inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-xs font-medium transition disabled:cursor-default',
                    'border-primary-300 bg-primary-50 text-primary-800 dark:border-primary-400/40 dark:bg-primary-400/10 dark:text-primary-200' => $active,
                    'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-white/10 dark:text-gray-300 dark:hover:bg-white/5' => ! $active,
                ])
            >
                <x-filament::icon :icon="$reaction->getIcon()" class="size-4" />
                <span class="sr-only">{{ $reaction->getLabel() }}</span>
                @if ($count > 0)
                    <span>{{ $count }}</span>
                @endif
            </button>
        @endif
    @endforeach
</div>

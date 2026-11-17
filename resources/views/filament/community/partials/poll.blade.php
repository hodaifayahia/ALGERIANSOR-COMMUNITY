{{--
    Community partial "poll" (Phase 4 contract §8.1, ADR P4-I), included with @include so $this is the page
    (InteractsWithPostCards::vote). Owner: p4-posts. Anonymous votes, changeable until the poll closes; results are
    shown after voting, to the author and the space's moderators, and to everyone once closed.

    @include('filament.community.partials.poll', ['post' => $post])   // options with votes_count and viewer_votes
--}}
@php
    use App\Support\Community\CommunityAccess;

    $member = filament()->auth()->user();
    $options = $post->pollOptions;
    $isOpen = $post->pollIsOpen();
    $selected = $options->filter(fn ($option): bool => (int) ($option->getAttribute('viewer_votes') ?? 0) > 0)->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
    $hasVoted = $selected !== [];
    $totalVotes = (int) $options->sum(fn ($option): int => (int) ($option->getAttribute('votes_count') ?? 0));
    $isAuthor = (int) $post->user_id === (int) $member->getKey();
    $isModerator = $post->space !== null && app(CommunityAccess::class)->isModerator($member, $post->space);
    $showResults = $hasVoted || $isAuthor || $isModerator || ! $isOpen;
    $canVote = $member->can('vote', $post);
    $inputType = $post->poll_allows_multiple ? 'checkbox' : 'radio';
@endphp

<div
    class="flex flex-col gap-3 rounded-xl border border-gray-200 p-4 dark:border-white/10"
    data-community-partial="poll"
    x-data="{ selected: @js($selected), editing: @js($canVote && ! $hasVoted) }"
>
    @if ($showResults)
        <ul class="flex flex-col gap-2" x-show="! editing">
            @foreach ($options as $option)
                @php
                    $votes = (int) ($option->getAttribute('votes_count') ?? 0);
                    $percent = $totalVotes > 0 ? (int) round($votes * 100 / $totalVotes) : 0;
                    $mine = in_array((int) $option->id, $selected, true);
                @endphp
                <li class="flex flex-col gap-1">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span @class(['text-gray-800 dark:text-gray-200', 'font-semibold' => $mine])>
                            {{ $option->label }}
                            @if ($mine)
                                <span class="text-xs font-normal text-primary-700 dark:text-primary-300">({{ __('posts.poll.your_choice') }})</span>
                            @endif
                        </span>
                        <span class="shrink-0 text-xs text-gray-500 dark:text-gray-400" dir="ltr">{{ $percent }}%</span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-white/10" role="presentation">
                        <div class="h-full rounded-full bg-primary-500" style="width: {{ $percent }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canVote)
        <form class="flex flex-col gap-2" x-show="editing" x-on:submit.prevent="$wire.vote(@js($post->uuid), selected)">
            <fieldset class="flex flex-col gap-2">
                <legend class="sr-only">{{ $post->title }}</legend>
                @foreach ($options as $option)
                    <label class="flex items-center gap-2 text-sm text-gray-800 dark:text-gray-200">
                        @if ($inputType === 'checkbox')
                            <x-filament::input.checkbox x-model.number="selected" value="{{ $option->id }}" />
                        @else
                            <x-filament::input.radio name="poll-{{ $post->uuid }}" x-on:change="selected = [{{ (int) $option->id }}]" :checked="in_array((int) $option->id, $selected, true)" />
                        @endif
                        <span>{{ $option->label }}</span>
                    </label>
                @endforeach
            </fieldset>

            @if ($post->poll_allows_multiple)
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('posts.poll.multiple_hint') }}</p>
            @endif

            <div>
                <x-filament::button type="submit" size="sm" x-bind:disabled="selected.length === 0">
                    {{ __('posts.actions.vote') }}
                </x-filament::button>
            </div>
        </form>

        @if ($hasVoted)
            <div x-show="! editing">
                <x-filament::link tag="button" size="sm" x-on:click="editing = true">{{ __('posts.actions.change_vote') }}</x-filament::link>
            </div>
        @endif
    @elseif (! $showResults)
        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('posts.poll.results_after_vote') }}</p>
    @endif

    <p class="flex flex-wrap gap-x-3 text-xs text-gray-500 dark:text-gray-400">
        @if ($showResults)
            <span>{{ __('posts.poll.votes_total', ['count' => $totalVotes]) }}</span>
        @endif
        @if (! $isOpen)
            <span class="font-medium">{{ __('posts.poll.closed') }}</span>
        @elseif ($post->poll_closes_at !== null)
            <span>{{ __('posts.poll.closes_at', ['date' => $post->poll_closes_at->isoFormat('LLL')]) }}</span>
        @endif
        <span>{{ __('posts.poll.anonymous') }}</span>
    </p>
</div>

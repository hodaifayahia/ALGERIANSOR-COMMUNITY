{{--
    App\Filament\Shared\Pages\Search\GlobalSearchPage (Phase 9 contract §8.1): search field (debounced), type chips,
    grouped preview with "see all", single-type paginated list, idle / too-short / empty states.

    @var list<\App\Enums\SearchType> $types
    @var \App\Support\Search\SearchTerm|null $term
    @var \App\Enums\SearchType|null $selected
    @var array<string, array{total: int, hits: list<\App\Support\Search\SearchHit>}> $preview
    @var \Illuminate\Pagination\LengthAwarePaginator<int, \App\Support\Search\SearchHit>|null $paginator
--}}
<x-filament-panels::page>
    <div class="flex flex-col gap-6" data-search-page>
        <div class="flex flex-col gap-3">
            <label for="asr-search-q" class="sr-only">{{ __('search.label') }}</label>
            <x-filament::input.wrapper prefix-icon="heroicon-o-magnifying-glass">
                <x-filament::input
                    id="asr-search-q"
                    type="search"
                    wire:model.live.debounce.400ms="q"
                    :placeholder="__('search.placeholder')"
                    maxlength="{{ \App\Support\Search\SearchTerm::maxLength() }}"
                    autocomplete="off"
                    autofocus
                />
            </x-filament::input.wrapper>

            <div class="flex flex-wrap gap-2" role="group" aria-label="{{ __('search.types') }}">
                <x-filament::button
                    size="sm"
                    :color="$selected === null ? 'primary' : 'gray'"
                    :outlined="$selected !== null"
                    wire:click="selectType(null)"
                    :aria-pressed="$selected === null ? 'true' : 'false'"
                >
                    {{ __('search.all') }}
                </x-filament::button>

                @foreach ($types as $searchType)
                    <x-filament::button
                        size="sm"
                        :icon="$searchType->getIcon()"
                        :color="$selected === $searchType ? 'primary' : 'gray'"
                        :outlined="$selected !== $searchType"
                        wire:click="selectType('{{ $searchType->value }}')"
                        :aria-pressed="$selected === $searchType ? 'true' : 'false'"
                    >
                        {{ $searchType->getLabel() }}
                    </x-filament::button>
                @endforeach
            </div>
        </div>

        @if ($term === null)
            <x-filament::section>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    {{ $tooShort ? __('search.too_short', ['min' => $minLength]) : __('search.idle') }}
                </p>
            </x-filament::section>
        @elseif ($selected === null)
            <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('search.results_for', ['term' => $term->value()]) }}</p>

            @forelse ($preview as $typeValue => $group)
                @php($groupType = \App\Enums\SearchType::from($typeValue))
                <x-filament::section :icon="$groupType->getIcon()" :heading="$groupType->getLabel()" :description="trans_choice('search.count', $group['total'], ['count' => $group['total']])">
                    @include('filament.search.partials.hits', ['hits' => $group['hits']])

                    @if ($group['total'] > count($group['hits']))
                        <div class="mt-4 flex justify-end">
                            <button type="button" wire:click="selectType('{{ $typeValue }}')" class="inline-flex items-center gap-1 text-sm font-semibold text-primary-600 hover:underline dark:text-primary-400">
                                {{ __('search.see_all', ['count' => $group['total']]) }}
                                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::ArrowRight" class="size-4 rtl:-scale-x-100" />
                            </button>
                        </div>
                    @endif
                </x-filament::section>
            @empty
                <x-filament::section>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('search.empty') }}</p>
                </x-filament::section>
            @endforelse
        @else
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    {{ __('search.results_for', ['term' => $term->value()]) }}
                    · {{ trans_choice('search.count', $paginator?->total() ?? 0, ['count' => $paginator?->total() ?? 0]) }}
                </p>
                <button type="button" wire:click="selectType(null)" class="inline-flex items-center gap-1 text-sm font-semibold text-primary-600 hover:underline dark:text-primary-400">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::ArrowLeft" class="size-4 rtl:-scale-x-100" />
                    {{ __('search.back') }}
                </button>
            </div>

            <x-filament::section :icon="$selected->getIcon()" :heading="$selected->getLabel()">
                @if ($paginator === null || $paginator->isEmpty())
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('search.empty') }}</p>
                @else
                    @include('filament.search.partials.hits', ['hits' => $paginator->items()])

                    @if ($paginator->hasPages())
                        <x-filament::pagination :paginator="$paginator" class="mt-4" />
                    @endif
                @endif
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>

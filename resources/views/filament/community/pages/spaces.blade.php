{{--
    App\Filament\Shared\Community\Pages\SpacesPage (Phase 4 contract §8.1): tabs, name search and space cards.
    Owner: p4-spaces.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $spaces = $this->spaces();
    $hasMore = $this->hasMore($spaces->count());
    $spaces = $spaces->take($this->limit);
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <x-filament::tabs :label="__('spaces.directory.tabs_label')">
                @foreach ($this->tabs() as $key => $tab)
                    <x-filament::tabs.item
                        :active="$this->tab === $key"
                        :badge="$tab['badge']"
                        wire:click="$set('tab', '{{ $key }}')"
                    >
                        {{ $tab['label'] }}
                    </x-filament::tabs.item>
                @endforeach
            </x-filament::tabs>

            <div class="w-full lg:max-w-xs">
                <label for="spaces-search" class="sr-only">{{ __('spaces.directory.search_label') }}</label>
                <x-filament::input.wrapper :prefix-icon="Heroicon::OutlinedMagnifyingGlass">
                    <x-filament::input
                        id="spaces-search"
                        type="search"
                        wire:model.live.debounce.400ms="search"
                        :placeholder="__('spaces.directory.search_placeholder')"
                        maxlength="100"
                    />
                </x-filament::input.wrapper>
            </div>
        </div>

        @if ($spaces->isEmpty())
            <x-asr.empty-state
                :icon="Heroicon::OutlinedUserGroup"
                :heading="__(filled($this->search) ? 'spaces.directory.empty.search.heading' : 'spaces.directory.empty.'.$this->tab.'.heading')"
                :description="__(filled($this->search) ? 'spaces.directory.empty.search.description' : 'spaces.directory.empty.'.$this->tab.'.description')"
            >
                @if (blank($this->search) && $this->tab === 'mine')
                    <x-filament::button
                        color="gray"
                        size="sm"
                        wire:click="$set('tab', 'discover')"
                    >
                        {{ __('spaces.directory.empty.mine.action') }}
                    </x-filament::button>
                @endif
            </x-asr.empty-state>
        @else
            <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($spaces as $space)
                    <li wire:key="space-{{ $space->uuid }}">
                        @include('filament.community.partials.space-card', ['space' => $space])
                    </li>
                @endforeach
            </ul>

            @if ($hasMore)
                <div class="flex justify-center">
                    <x-filament::button color="gray" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore">
                        {{ __('spaces.directory.load_more') }}
                    </x-filament::button>
                </div>
            @endif
        @endif
    </div>
</x-filament-panels::page>

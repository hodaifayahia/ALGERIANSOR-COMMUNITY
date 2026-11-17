{{--
    App\Filament\Shared\Community\Pages\SpacePage (Phase 4 contract §8.1): header with the viewer's state actions,
    then the posts (p4-posts stream), about and members tabs. Owner: p4-spaces.
--}}
@php
    use App\Enums\PostType;
    use App\Enums\SpaceAccess;
    use Filament\Support\Icons\Heroicon;

    $space = $this->getSpace();
    $member = auth()->user();
    $groups = $this->memberGroups();
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        @include('filament.community.partials.space-header', ['space' => $space])

        <x-filament::tabs :label="__('spaces.page.tabs_label')">
            @foreach (\App\Filament\Shared\Community\Pages\SpacePage::TABS as $key)
                <x-filament::tabs.item
                    :active="$this->tab === $key"
                    wire:click="$set('tab', '{{ $key }}')"
                >
                    {{ __('spaces.page.tabs.'.$key) }}
                </x-filament::tabs.item>
            @endforeach
        </x-filament::tabs>

        @if ($this->tab === 'about')
            @include('filament.community.partials.space-about', ['space' => $space, 'leaders' => $groups['leaders']])
        @elseif ($this->tab === 'members')
            @include('filament.community.partials.space-members', ['space' => $space, 'groups' => $groups])
        @elseif ($member->can('viewPosts', $space))
            <section aria-label="{{ __('spaces.page.tabs.posts') }}" class="flex flex-col gap-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div class="w-full sm:max-w-xs">
                        <label for="space-post-type" class="sr-only">{{ __('spaces.page.type_filter') }}</label>
                        <x-filament::input.wrapper>
                            <x-filament::input.select id="space-post-type" wire:model.live="type">
                                <option value="">{{ __('spaces.page.all_types') }}</option>
                                @foreach (PostType::cases() as $postType)
                                    <option value="{{ $postType->value }}">{{ $postType->getLabel() }}</option>
                                @endforeach
                            </x-filament::input.select>
                        </x-filament::input.wrapper>
                    </div>

                    <div class="flex items-center gap-2">
                        {{ $this->createPostAction }}
                    </div>
                </div>

                @include('filament.community.partials.new-posts-indicator')
                @include('filament.community.partials.post-list')
            </section>
        @else
            <x-asr.empty-state
                :icon="Heroicon::OutlinedLockClosed"
                :heading="__('spaces.page.locked.heading')"
                :description="__($space->access === SpaceAccess::Request ? 'spaces.page.locked.request' : 'spaces.page.locked.invite')"
            />
        @endif
    </div>
</x-filament-panels::page>

{{--
    App\Filament\Shared\Pages\Talents\TalentDirectory (Phase 8 contract §8.1, ADR P8-B). Owner: p8-talents.
    Search and filters, then cards of the profiles the viewer may see; hide/show for moderators.
--}}
@php
    use App\Filament\Shared\Pages\Talents\TalentProfileView;
    use Filament\Support\Icons\Heroicon;

    $member = $this->getMember();
    $profiles = $this->profiles();
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <div class="grid gap-3 sm:grid-cols-[1fr_auto_auto] sm:items-center">
            <x-filament::input.wrapper :prefix-icon="Heroicon::OutlinedMagnifyingGlass">
                <x-filament::input
                    type="search"
                    wire:model.live.debounce.400ms="q"
                    :placeholder="__('talents.directory.search')"
                    :aria-label="__('talents.directory.search')"
                    maxlength="100"
                />
            </x-filament::input.wrapper>

            <x-filament::input.wrapper>
                <x-filament::input.select wire:model.live="category" :aria-label="__('talents.directory.category')">
                    <option value="">{{ __('talents.directory.all_categories') }}</option>
                    @foreach ($this->categoryOptions() as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-filament::input.select>
            </x-filament::input.wrapper>

            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                <x-filament::input.checkbox wire:model.live="open" />
                <span>{{ __('talents.directory.open_only') }}</span>
            </label>
        </div>

        @if ($profiles->isEmpty())
            <x-asr.empty-state
                :icon="Heroicon::OutlinedUserGroup"
                :heading="__('talents.directory.empty')"
                :description="__('talents.directory.empty_help')"
            />
        @else
            <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($profiles as $profile)
                    @php
                        $owner = $profile->user;
                        $faculty = $owner?->profile?->faculty?->name;
                        $canHide = $member->can('hide', $profile);
                    @endphp
                    <li wire:key="talent-{{ $profile->uuid }}" data-talent="{{ $profile->uuid }}" class="flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <div class="flex items-center gap-3">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary-50 text-base font-bold text-primary-700 dark:bg-primary-400/10 dark:text-primary-300" aria-hidden="true">{{ $owner?->initials }}</span>
                            <div class="flex min-w-0 flex-col">
                                <a href="{{ TalentProfileView::getUrl(['profile' => $profile->uuid]) }}" class="truncate text-base font-semibold text-gray-950 hover:underline dark:text-white">{{ $owner?->display_name }}</a>
                                @if ($faculty)
                                    <span class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $faculty }}</span>
                                @endif
                            </div>
                        </div>

                        <p class="text-sm font-medium text-primary-700 dark:text-primary-300">{{ $profile->headline }}</p>

                        @if ($profile->categoryCases() !== [])
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($profile->categoryCases() as $category)
                                    <x-filament::badge color="gray" size="sm" :icon="$category->getIcon()">{{ $category->getLabel() }}</x-filament::badge>
                                @endforeach
                            </div>
                        @endif

                        @if (! empty($profile->skills))
                            <p class="text-sm text-gray-600 dark:text-gray-400">
                                {{ implode(' · ', array_slice($profile->skills, 0, 3)) }}
                            </p>
                        @endif

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-1.5">
                                @if ($profile->is_open_to_opportunities)
                                    <x-filament::badge color="success" size="sm" :icon="Heroicon::OutlinedBriefcase">{{ __('talents.directory.open') }}</x-filament::badge>
                                @endif
                                @if ($profile->isHidden())
                                    <x-filament::badge color="danger" size="sm" :icon="Heroicon::OutlinedEyeSlash">{{ __('talents.directory.hidden') }}</x-filament::badge>
                                @endif
                            </div>
                            @if ($canHide)
                                <x-filament::button
                                    size="sm"
                                    color="gray"
                                    :icon="$profile->isHidden() ? Heroicon::OutlinedEye : Heroicon::OutlinedEyeSlash"
                                    wire:click="toggleHidden('{{ $profile->uuid }}')"
                                    wire:confirm="{{ $profile->isHidden() ? __('talents.directory.show_confirm') : __('talents.directory.hide_confirm') }}"
                                >
                                    {{ $profile->isHidden() ? __('talents.directory.show') : __('talents.directory.hide') }}
                                </x-filament::button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            <x-filament::pagination :paginator="$profiles" />
        @endif
    </div>
</x-filament-panels::page>

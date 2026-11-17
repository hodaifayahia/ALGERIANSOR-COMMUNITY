{{--
    Community partial "space-card" (Phase 4 contract §8.1), included with @include so $this is the SpacesPage.
    Data: $space (with media and active_memberships_count; the viewer's memberships preloaded). Owner: p4-spaces.
--}}
@php
    use App\Enums\SpaceAccess;
    use App\Enums\SpaceMemberStatus;
    use Filament\Support\Enums\IconSize;

    $membership = $this->membershipFor($space);
    $status = $membership?->status;
    $coverUrl = $space->coverUrl();
    $url = $this->spaceUrl($space);
@endphp

<article class="flex h-full flex-col overflow-hidden rounded-card bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <a href="{{ $url }}" class="block aspect-[3/1] bg-gradient-to-br from-primary-100 via-sand-100 to-accent-100 dark:from-primary-500/20 dark:via-white/5 dark:to-accent-400/10" tabindex="-1" aria-hidden="true">
        @if ($coverUrl)
            <img src="{{ $coverUrl }}" alt="" class="size-full object-cover" loading="lazy" />
        @else
            <span class="flex size-full items-center justify-center text-primary-700/70 dark:text-primary-300/70">
                <x-filament::icon :icon="$space->kind->getIcon()" :size="IconSize::ExtraLarge" />
            </span>
        @endif
    </a>

    <div class="flex flex-1 flex-col gap-3 p-4">
        <div class="flex flex-wrap items-center gap-2">
            <x-filament::badge :color="$space->kind->getColor()" :icon="$space->kind->getIcon()" size="sm">
                {{ $space->kind->getLabel() }}
            </x-filament::badge>
            <x-filament::badge :color="$space->access->getColor()" :icon="$space->access->getIcon()" size="sm">
                {{ $space->access->getLabel() }}
            </x-filament::badge>
        </div>

        <h3 class="text-base font-semibold text-gray-950 dark:text-white">
            <a href="{{ $url }}" class="hover:underline focus-visible:underline">{{ $space->name }}</a>
        </h3>

        @if (filled($space->description))
            <p class="line-clamp-3 text-sm leading-relaxed text-gray-600 dark:text-gray-300">{{ $space->description }}</p>
        @endif

        <p class="text-xs text-gray-500 dark:text-gray-400">
            {{ __('community.common.members_count', ['count' => $space->active_memberships_count ?? 0]) }}
        </p>

        <div class="mt-auto flex flex-wrap items-center gap-2 pt-1">
            @if ($status === SpaceMemberStatus::Active)
                <x-filament::badge color="success" size="sm">
                    {{ __('spaces.states.'.$membership->role->value) }}
                </x-filament::badge>
                <x-filament::button tag="a" :href="$url" size="sm" color="gray">
                    {{ __('spaces.actions.open') }}
                </x-filament::button>
            @elseif ($status === SpaceMemberStatus::Pending)
                <x-filament::badge color="warning" size="sm">{{ __('spaces.states.pending') }}</x-filament::badge>
                <x-filament::button size="sm" color="gray" wire:click="cancelRequest('{{ $space->uuid }}')">
                    {{ __('spaces.actions.cancel_request') }}
                </x-filament::button>
            @elseif ($status === SpaceMemberStatus::Invited)
                <x-filament::button size="sm" wire:click="acceptInvitation('{{ $space->uuid }}')">
                    {{ __('spaces.actions.accept') }}
                </x-filament::button>
                <x-filament::button size="sm" color="gray" wire:click="declineInvitation('{{ $space->uuid }}')">
                    {{ __('spaces.actions.decline') }}
                </x-filament::button>
            @elseif ($space->access === SpaceAccess::Open)
                <x-filament::button size="sm" wire:click="join('{{ $space->uuid }}')">
                    {{ __('spaces.actions.join') }}
                </x-filament::button>
            @elseif ($space->access === SpaceAccess::Request)
                <x-filament::button size="sm" wire:click="join('{{ $space->uuid }}')">
                    {{ __('spaces.actions.request') }}
                </x-filament::button>
            @endif
        </div>
    </div>
</article>

{{--
    Community partial "space-header" (Phase 4 contract §8.1), included with @include so $this is the SpacePage:
    cover, name, badges, member count, the viewer's state and the state actions. Data: $space. Owner: p4-spaces.
--}}
@php
    use App\Enums\SpaceMemberStatus;
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;

    $membership = $this->membership();
    $coverUrl = $space->coverUrl('webp') ?? $space->coverUrl();
@endphp

<header class="overflow-hidden rounded-card bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div class="aspect-[4/1] min-h-24 bg-gradient-to-br from-primary-100 via-sand-100 to-accent-100 dark:from-primary-500/20 dark:via-white/5 dark:to-accent-400/10">
        @if ($coverUrl)
            <img src="{{ $coverUrl }}" alt="" class="size-full object-cover" />
        @else
            <span class="flex size-full items-center justify-center text-primary-700/70 dark:text-primary-300/70" aria-hidden="true">
                <x-filament::icon :icon="$space->kind->getIcon()" :size="IconSize::ExtraLarge" />
            </span>
        @endif
    </div>

    <div class="flex flex-col gap-4 p-4 sm:p-6 lg:flex-row lg:items-end lg:justify-between">
        <div class="flex min-w-0 flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <x-filament::badge :color="$space->kind->getColor()" :icon="$space->kind->getIcon()" size="sm">
                    {{ $space->kind->getLabel() }}
                </x-filament::badge>
                <x-filament::badge :color="$space->access->getColor()" :icon="$space->access->getIcon()" size="sm">
                    {{ $space->access->getLabel() }}
                </x-filament::badge>
                @if ($membership?->status === SpaceMemberStatus::Active)
                    <x-filament::badge color="success" size="sm">{{ __('spaces.states.'.$membership->role->value) }}</x-filament::badge>
                @elseif ($membership?->status === SpaceMemberStatus::Pending)
                    <x-filament::badge color="warning" size="sm">{{ __('spaces.states.pending') }}</x-filament::badge>
                @elseif ($membership?->status === SpaceMemberStatus::Invited)
                    <x-filament::badge color="info" size="sm">{{ __('spaces.states.invited') }}</x-filament::badge>
                @endif
                @if ($membership?->isActive() && $membership->isMuted())
                    <x-filament::badge color="warning" :icon="Heroicon::OutlinedSpeakerXMark" size="sm">
                        {{ __('spaces.states.muted_until', ['date' => $membership->muted_until?->translatedFormat('j F Y')]) }}
                    </x-filament::badge>
                @endif
            </div>

            <h1 class="text-2xl font-bold tracking-tight text-gray-950 sm:text-3xl dark:text-white">{{ $space->name }}</h1>

            <p class="text-sm text-gray-600 dark:text-gray-400">
                {{ __('community.common.members_count', ['count' => $space->active_memberships_count ?? 0]) }}
            </p>

            @if ($membership?->status === SpaceMemberStatus::Invited)
                <p class="text-sm text-gray-700 dark:text-gray-300">{{ __('spaces.page.invited_notice') }}</p>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @foreach ($this->stateActions() as $action)
                {{ $this->{$action.'Action'} }}
            @endforeach
        </div>
    </div>
</header>

{{--
    Community partial "space-members" (Phase 4 contract §8.1), included with @include so $this is the SpacePage:
    the active members and, for those who manage the members, the join requests, invitations and bans with their
    actions (each named by the member's UUID). Data: $space, $groups (SpacePage::memberGroups()). Owner: p4-spaces.
--}}
@php
    use App\Enums\SpaceRole;

    $manages = $this->canManageMembers();
    $sections = $manages
        ? ['pending' => $groups['pending'], 'invited' => $groups['invited'], 'banned' => $groups['banned']]
        : [];
    $viewerId = auth()->id();
    $total = (int) ($space->active_memberships_count ?? 0);
@endphp

<div class="flex flex-col gap-6">
    @foreach ($sections as $key => $rows)
        @if ($rows->isNotEmpty())
            <x-filament::section :heading="__('spaces.members.sections.'.$key, ['count' => $rows->count()])">
                <ul role="list" class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach ($rows as $row)
                        <li class="flex flex-wrap items-center justify-between gap-3 py-3" wire:key="member-{{ $key }}-{{ $row->user->uuid }}">
                            <div class="flex min-w-0 items-center gap-3">
                                <x-filament-panels::avatar.user :user="$row->user" size="md" />
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $row->user->display_name }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ __('spaces.members.since.'.$key, ['date' => ($row->updated_at ?? $row->created_at)?->translatedFormat('j F Y')]) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3">
                                @if ($key === 'pending')
                                    {{ ($this->approveAction)(['user' => $row->user->uuid]) }}
                                    {{ ($this->rejectAction)(['user' => $row->user->uuid]) }}
                                @elseif ($key === 'invited')
                                    {{ ($this->withdrawInvitationAction)(['user' => $row->user->uuid]) }}
                                @else
                                    {{ ($this->unbanAction)(['user' => $row->user->uuid]) }}
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </x-filament::section>
        @endif
    @endforeach

    <x-filament::section :heading="__('spaces.members.sections.active', ['count' => $total])">
        @if ($groups['active']->isEmpty())
            <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('spaces.members.empty') }}</p>
        @else
            <ul role="list" class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach ($groups['active'] as $row)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-3" wire:key="member-active-{{ $row->user->uuid }}">
                        <div class="flex min-w-0 items-center gap-3">
                            <x-filament-panels::avatar.user :user="$row->user" size="md" />
                            <div class="flex min-w-0 flex-col gap-1">
                                <p class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $row->user->display_name }}</p>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($row->role !== SpaceRole::Member)
                                        <x-filament::badge :color="$row->role->getColor()" size="sm">{{ $row->role->getLabel() }}</x-filament::badge>
                                    @endif
                                    @if ($row->club_office !== null)
                                        <x-filament::badge color="gray" size="sm">{{ $row->club_office->getLabel() }}</x-filament::badge>
                                    @endif
                                    @if ($manages && $row->isMuted())
                                        <x-filament::badge color="warning" size="sm">
                                            {{ __('spaces.states.muted_until', ['date' => $row->muted_until?->translatedFormat('j F Y')]) }}
                                        </x-filament::badge>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if ($manages && $row->role !== SpaceRole::Owner && $row->user_id !== $viewerId)
                            <div class="flex flex-wrap items-center gap-3">
                                @php($arguments = ['user' => $row->user->uuid])
                                {{ ($this->changeRoleAction)($arguments) }}
                                {{ ($this->assignOfficeAction)($arguments) }}
                                @if ($row->isMuted())
                                    {{ ($this->unmuteAction)($arguments) }}
                                @else
                                    {{ ($this->muteAction)($arguments) }}
                                @endif
                                {{ ($this->removeAction)($arguments) }}
                                {{ ($this->banAction)($arguments) }}
                            </div>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if ($total > $groups['active']->count())
                <div class="flex flex-wrap items-center justify-between gap-3 pt-3">
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ __('spaces.members.more', ['count' => $total - $groups['active']->count()]) }}
                    </p>
                    @if ($groups['active']->count() < \App\Filament\Shared\Community\Pages\SpacePage::MEMBERS_MAX)
                        <x-filament::button color="gray" size="sm" wire:click="loadMoreMembers" wire:target="loadMoreMembers" data-test="members-load-more">
                            {{ __('spaces.members.load_more') }}
                        </x-filament::button>
                    @endif
                </div>
            @endif
        @endif
    </x-filament::section>
</div>

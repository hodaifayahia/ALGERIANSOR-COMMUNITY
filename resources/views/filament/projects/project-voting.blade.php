{{--
    App\Filament\Shared\Pages\Projects\ProjectVoting (Phase 7 contract §8.1, ADR P7-F): open windows as cards with the
    vote toggle and days left (no count before the window closes), and closed results sorted by votes. Owner: p7-srfp.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $member = $this->getMember();
    $isOpenTab = $this->tab === 'open';
    $projects = $isOpenTab ? $this->openProjects() : $this->closedProjects();
    $voted = $isOpenTab ? $this->votedIds() : [];
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <x-filament::tabs :label="__('navigation.pages.project_voting')">
            <x-filament::tabs.item :active="$isOpenTab" wire:click="setTab('open')" :icon="Heroicon::OutlinedHandThumbUp">
                {{ __('projects.voting.tabs.open') }}
            </x-filament::tabs.item>
            <x-filament::tabs.item :active="! $isOpenTab" wire:click="setTab('results')" :icon="Heroicon::OutlinedChartBar">
                {{ __('projects.voting.tabs.results') }}
            </x-filament::tabs.item>
        </x-filament::tabs>

        @if ($projects->isEmpty())
            <x-asr.empty-state
                :icon="Heroicon::OutlinedHandThumbUp"
                :heading="$isOpenTab ? __('projects.voting.empty_open') : __('projects.voting.empty_results')"
            />
        @else
            <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($projects as $project)
                    @php
                        $hasVoted = in_array((int) $project->id, $voted, true);
                        $isTeam = $isOpenTab && $project->isMember($member);
                    @endphp
                    <li wire:key="voting-{{ $project->uuid }}" class="flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-filament::badge color="gray">{{ $project->category->getLabel() }}</x-filament::badge>
                            @foreach ($project->causes as $cause)
                                <x-filament::badge color="info" size="sm">{{ $cause->name }}</x-filament::badge>
                            @endforeach
                        </div>
                        <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $project->title }}</p>
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $project->summary }}</p>

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2">
                            @if ($isOpenTab)
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('projects.voting.days_left', ['count' => max(0, (int) ceil(now()->diffInDays($project->voting_ends_at)))]) }}
                                </span>
                                @if ($isTeam)
                                    <x-filament::badge color="gray">{{ __('projects.voting.own_project') }}</x-filament::badge>
                                @else
                                    <x-filament::button
                                        size="sm"
                                        :color="$hasVoted ? 'gray' : 'primary'"
                                        :icon="$hasVoted ? Heroicon::OutlinedXMark : Heroicon::OutlinedHandThumbUp"
                                        wire:click="toggleVote('{{ $project->uuid }}')"
                                        :aria-pressed="$hasVoted ? 'true' : 'false'"
                                    >
                                        {{ $hasVoted ? __('projects.voting.withdraw') : __('projects.voting.vote') }}
                                    </x-filament::button>
                                @endif
                            @else
                                <span class="text-sm font-semibold text-gray-950 dark:text-white">
                                    {{ __('projects.voting.count', ['count' => $project->votes_count]) }}
                                </span>
                                <span class="text-xs text-gray-500 dark:text-gray-400">
                                    {{ __('projects.voting.closed_on', ['date' => $project->voting_ends_at?->isoFormat('LL')]) }}
                                </span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-panels::page>

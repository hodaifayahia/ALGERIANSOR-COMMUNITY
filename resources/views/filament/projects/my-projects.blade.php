{{--
    App\Filament\Shared\Pages\Projects\MyProjects (Phase 7 contract §8.1): the student's SRFP projects as cards (status,
    team size, last update). The "new project" action is in the page header. Owner: p7-srfp.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $projects = $this->projects();
    $member = $this->getMember();
@endphp

<x-filament-panels::page>
    @if ($projects->isEmpty())
        <x-asr.empty-state
            :icon="Heroicon::OutlinedLightBulb"
            :heading="__('projects.empty.heading')"
            :description="__('projects.empty.description')"
        />
    @else
        <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($projects as $project)
                <li wire:key="project-{{ $project->uuid }}">
                    <a
                        href="{{ $this->workspaceUrl($project) }}"
                        class="flex h-full flex-col gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 transition hover:ring-primary-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 dark:bg-gray-900 dark:ring-white/10"
                    >
                        <div class="flex flex-wrap items-center gap-2">
                            <x-filament::badge :color="$project->status->getColor()">{{ $project->status->getLabel() }}</x-filament::badge>
                            <x-filament::badge color="gray">{{ $project->category->getLabel() }}</x-filament::badge>
                            @if ($project->isLead($member))
                                <x-filament::badge color="info">{{ __('enums.project_member_role.lead') }}</x-filament::badge>
                            @endif
                        </div>
                        <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $project->title }}</p>
                        <p class="line-clamp-3 text-sm text-gray-600 dark:text-gray-400">{{ $project->summary }}</p>
                        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                            <span class="flex items-center gap-1">
                                <x-filament::icon :icon="Heroicon::OutlinedUsers" class="h-4 w-4" />
                                {{ __('projects.card.team_size', ['count' => $project->members_count]) }}
                            </span>
                            <span>{{ __('projects.card.updated', ['date' => $project->updated_at?->isoFormat('LL')]) }}</span>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-filament-panels::page>

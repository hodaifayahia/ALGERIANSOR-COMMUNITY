{{--
    App\Filament\Shared\Pages\Projects\ProjectWorkspace (Phase 7 contract §8.1): stepper, content form, team, decision,
    reviews as the team sees them (no reviewer name, no private comment), attachments and votes. Header actions:
    submit, withdraw, start, consent, leave, delete. Owner: p7-srfp.
--}}
@php
    use App\Enums\ProjectStatus;
    use Filament\Support\Icons\Heroicon;

    $project = $this->getProject();
    $member = $this->getMember();
    $isTeam = $project->isMember($member);
    $team = $this->team();
    $reviews = $isTeam ? $this->teamReviews() : collect();
    $attachments = $isTeam ? $this->attachments() : collect();
    $votes = $this->voteCount();
    $canEdit = $this->canEdit();
    $status = $project->status;
    $currentStep = match ($status) {
        ProjectStatus::NeedsChanges, ProjectStatus::Rejected => 'under_review',
        default => $status->value,
    };
    $currentIndex = array_search($currentStep, $this::STEPS, true);
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <nav aria-label="{{ __('projects.workspace.progress') }}" class="overflow-x-auto">
            <ol role="list" class="flex min-w-max items-center gap-2 text-sm">
                @foreach ($this::STEPS as $index => $step)
                    @php
                        $state = $index < $currentIndex ? 'done' : ($index === $currentIndex ? 'current' : 'todo');
                    @endphp
                    <li class="flex items-center gap-2" @if ($state === 'current') aria-current="step" @endif>
                        <span @class([
                            'flex items-center gap-1 rounded-full px-3 py-1 font-medium',
                            'bg-primary-600 text-white' => $state === 'current',
                            'bg-primary-50 text-primary-700 dark:bg-primary-500/10 dark:text-primary-300' => $state === 'done',
                            'bg-gray-100 text-gray-500 dark:bg-white/5 dark:text-gray-400' => $state === 'todo',
                        ])>
                            @if ($state === 'done')
                                <x-filament::icon :icon="Heroicon::OutlinedCheck" class="h-4 w-4" />
                            @endif
                            {{ ProjectStatus::from($step)->getLabel() }}
                        </span>
                        @if (! $loop->last)
                            <x-filament::icon :icon="Heroicon::OutlinedChevronLeft" class="h-4 w-4 text-gray-400 ltr:rotate-180" />
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        @if ($isTeam && in_array($status, [ProjectStatus::NeedsChanges, ProjectStatus::Rejected, ProjectStatus::Accepted], true) && filled($project->decision_note))
            <x-asr.card
                :icon="$status === ProjectStatus::Rejected ? Heroicon::OutlinedXCircle : Heroicon::OutlinedChatBubbleLeftEllipsis"
                :icon-color="$status === ProjectStatus::Rejected ? 'danger' : 'primary'"
                :heading="__('projects.workspace.decision', ['status' => $status->getLabel()])"
            >
                <p class="text-sm break-words text-gray-700 dark:text-gray-300">{!! nl2br(e($project->decision_note)) !!}</p>
            </x-asr.card>
        @endif

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="flex flex-col gap-6 lg:col-span-2">
                <form wire:submit="save" class="flex flex-col gap-4">
                    {{ $this->form }}

                    @if ($canEdit)
                        <div class="flex justify-start">
                            <x-filament::button type="submit" :icon="Heroicon::OutlinedCheck">
                                {{ __('projects.actions.save') }}
                            </x-filament::button>
                        </div>
                    @endif
                </form>

                @if ($reviews->isNotEmpty())
                    <x-filament::section :heading="__('projects.workspace.reviews')">
                        <ul role="list" class="divide-y divide-gray-950/5 dark:divide-white/10">
                            @foreach ($reviews as $review)
                                <li wire:key="review-{{ $loop->iteration }}" class="flex flex-col gap-2 py-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-medium text-gray-950 dark:text-white">
                                            {{ __('projects.workspace.reviewer_n', ['n' => \Illuminate\Support\Number::format($loop->iteration, locale: \Illuminate\Support\Number::defaultLocale())]) }}
                                        </span>
                                        @if ($review->recommendation)
                                            <x-filament::badge :color="$review->recommendation->getColor()">{{ $review->recommendation->getLabel() }}</x-filament::badge>
                                        @endif
                                    </div>
                                    @if (filled($review->public_comment))
                                        <p class="text-sm break-words text-gray-700 dark:text-gray-300">{!! nl2br(e($review->public_comment)) !!}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </x-filament::section>
                @endif
            </div>

            <div class="flex flex-col gap-6">
                <x-filament::section :heading="__('models.attributes.team')">
                    <x-slot name="afterHeader">
                        {{ $this->addMemberAction }}
                    </x-slot>

                    <ul role="list" class="divide-y divide-gray-950/5 dark:divide-white/10">
                        @foreach ($team as $row)
                            <li wire:key="member-{{ $row->id }}" class="flex items-center justify-between gap-3 py-2">
                                <div class="flex min-w-0 items-center gap-2">
                                    <x-filament::icon :icon="Heroicon::OutlinedUser" class="h-4 w-4 shrink-0 text-gray-400" />
                                    <span class="truncate text-sm text-gray-950 dark:text-white">{{ $row->user?->display_name ?? __('projects.workspace.former_member') }}</span>
                                    <x-filament::badge size="sm" :color="$row->isLead() ? 'info' : 'gray'">{{ $row->role->getLabel() }}</x-filament::badge>
                                </div>
                                @if (! $row->isLead() && $row->user && ! $row->user->is($member) && $member->can('manageTeam', $project))
                                    {{ ($this->removeMemberAction)(['member' => $row->user->uuid]) }}
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-filament::section>

                <x-filament::section :heading="__('projects.workspace.status')">
                    <dl class="flex flex-col gap-3 text-sm">
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('models.attributes.project_status') }}</dt>
                            <dd><x-filament::badge :color="$status->getColor()">{{ $status->getLabel() }}</x-filament::badge></dd>
                        </div>
                        @if ($project->submitted_at)
                            <div>
                                <dt class="text-gray-500 dark:text-gray-400">{{ __('models.attributes.submitted_at') }}</dt>
                                <dd class="text-gray-950 dark:text-white">{{ $project->submitted_at->isoFormat('LL') }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('projects.workspace.public_page') }}</dt>
                            <dd class="text-gray-950 dark:text-white">{{ $project->is_public ? __('projects.workspace.public_yes') : __('projects.workspace.public_no') }}</dd>
                        </div>
                        @if ($project->voting_starts_at)
                            <div>
                                <dt class="text-gray-500 dark:text-gray-400">{{ __('models.attributes.votes') }}</dt>
                                <dd class="text-gray-950 dark:text-white">
                                    @if ($votes !== null)
                                        {{ __('projects.voting.count', ['count' => $votes]) }}
                                    @else
                                        {{ __('projects.voting.hidden_until', ['date' => $project->voting_ends_at?->isoFormat('LLL')]) }}
                                    @endif
                                </dd>
                            </div>
                        @endif
                    </dl>
                </x-filament::section>

                @if ($isTeam)
                <x-filament::section :heading="__('models.attributes.attachments')">
                    @if ($attachments->isEmpty())
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('projects.workspace.no_attachments') }}</p>
                    @else
                        <ul role="list" class="flex flex-col gap-2">
                            @foreach ($attachments as $file)
                                <li wire:key="file-{{ $file->uuid }}">
                                    <a href="{{ route('projects.files.show', $file->uuid) }}" class="flex items-center gap-2 text-sm text-primary-600 hover:underline dark:text-primary-400">
                                        <x-filament::icon :icon="Heroicon::OutlinedPaperClip" class="h-4 w-4 shrink-0" />
                                        <span class="truncate">{{ $file->file_name }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-filament::section>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>

{{--
    App\Filament\Shared\Pages\Projects\ReviewProject (Phase 7 contract §8.1, ADR P7-E): the project read-only with its
    attachments, the rubric form, the live weighted total, "save draft" and "submit". Owner: p7-srfp.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $review = $this->getReview();
    $project = $this->getProject();
    $project->loadMissing('causes');
    $attachments = $this->attachments();
    $total = $this->liveTotal();
    $canScore = $this->canScore();
    $details = [
        'problem' => $project->problem,
        'target_community' => $project->target_community,
        'solution' => $project->solution,
        'required_support' => $project->required_support,
    ];
@endphp

<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-5">
        <div class="flex flex-col gap-6 lg:col-span-2">
            <x-filament::section :heading="$project->title">
                <div class="flex flex-col gap-4 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::badge :color="$project->status->getColor()">{{ $project->status->getLabel() }}</x-filament::badge>
                        <x-filament::badge color="gray">{{ $project->category->getLabel() }}</x-filament::badge>
                        @foreach ($project->causes as $cause)
                            <x-filament::badge color="info" size="sm">{{ $cause->name }}</x-filament::badge>
                        @endforeach
                    </div>
                    <p class="text-gray-700 dark:text-gray-300">{{ $project->summary }}</p>
                    <dl class="flex flex-col gap-3">
                        @foreach ($details as $column => $value)
                            @if (filled($value))
                                <div>
                                    <dt class="font-medium text-gray-950 dark:text-white">{{ __('models.attributes.'.$column) }}</dt>
                                    <dd class="break-words text-gray-700 dark:text-gray-300">{!! nl2br(e($value)) !!}</dd>
                                </div>
                            @endif
                        @endforeach
                        @if ($project->budget_estimate !== null)
                            <div>
                                <dt class="font-medium text-gray-950 dark:text-white">{{ __('models.attributes.budget_estimate') }}</dt>
                                <dd class="text-gray-700 dark:text-gray-300">{{ \Illuminate\Support\Number::format((float) $project->budget_estimate, locale: \Illuminate\Support\Number::defaultLocale()) }}</dd>
                            </div>
                        @endif
                        @if ($project->duration_months !== null)
                            <div>
                                <dt class="font-medium text-gray-950 dark:text-white">{{ __('models.attributes.duration_months') }}</dt>
                                <dd class="text-gray-700 dark:text-gray-300">{{ $project->duration_months }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            </x-filament::section>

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
        </div>

        <div class="flex flex-col gap-4 lg:col-span-3">
            @if ($review->isSubmitted())
                <x-asr.card :icon="Heroicon::OutlinedCheckCircle" :heading="__('projects.review.already_submitted', ['date' => $review->submitted_at?->isoFormat('LL')])" />
            @elseif (! $canScore)
                <x-asr.card :icon="Heroicon::OutlinedLockClosed" icon-color="gray" :heading="__('projects.review.closed')" />
            @endif

            {{ $this->form }}

            <div class="sticky bottom-0 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-sm font-semibold text-gray-950 dark:text-white" aria-live="polite">
                    @if ($total !== null)
                        {{ __('projects.review.total', ['total' => \Illuminate\Support\Number::format($total, precision: 2, locale: \Illuminate\Support\Number::defaultLocale())]) }}
                    @else
                        {{ __('projects.review.total_pending') }}
                    @endif
                </p>
                @if ($canScore)
                    <div class="flex flex-wrap gap-2">
                        <x-filament::button color="gray" :icon="Heroicon::OutlinedBookmark" wire:click="saveDraft">
                            {{ __('projects.review.save_draft') }}
                        </x-filament::button>
                        {{ $this->submitAction }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>

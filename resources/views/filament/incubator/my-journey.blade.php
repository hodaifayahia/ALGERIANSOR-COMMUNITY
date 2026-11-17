{{--
    App\Filament\Shared\Pages\Incubator\MyJourney (Phase 7 contract §8.1): the student's journey. Writes (start,
    details, canvas, mentor, stage submission) are header actions. Owner: p7-mfi.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $journey = $this->getJourney();
@endphp

<x-filament-panels::page>
    @if ($journey === null)
        <x-asr.empty-state :icon="Heroicon::OutlinedRocketLaunch" :heading="__('incubator.empty_journey.heading')" :description="__('incubator.empty_journey.description')" />
    @else
        @php
            $journey->loadMissing(['feedback.author', 'feedback.canvas']);
            $pending = $journey->pendingSubmission;
            $submissions = $this->submissions();
            $lastReviewed = $submissions->first(fn ($submission) => ! $submission->isPending());
            $results = $this->pitchResults();
        @endphp

        <div class="flex flex-col gap-6">
            <x-filament::section>
                <div class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-bold text-gray-950 dark:text-white">{{ $journey->venture_name }}</h2>
                        @if ($journey->is_social_enterprise)
                            <x-filament::badge color="success" :icon="Heroicon::OutlinedHeart">{{ __('incubator.fields.is_social_enterprise') }}</x-filament::badge>
                        @endif
                        <x-filament::badge :color="$journey->is_public ? 'info' : 'gray'">
                            {{ $journey->is_public ? __('incubator.public') : __('incubator.private') }}
                        </x-filament::badge>
                    </div>
                    @if (filled($journey->tagline))
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ $journey->tagline }}</p>
                    @endif
                    @include('filament.incubator.partials.stepper', ['journey' => $journey])
                    <dl class="grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('incubator.fields.mentor') }}</dt>
                            <dd class="text-gray-950 dark:text-white">{{ $journey->mentor?->display_name ?? __('incubator.fields.no_mentor') }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-500 dark:text-gray-400">{{ __('incubator.fields.project') }}</dt>
                            <dd class="text-gray-950 dark:text-white">{{ $journey->project?->title ?? __('incubator.fields.no_project') }}</dd>
                        </div>
                    </dl>
                </div>
            </x-filament::section>

            @if ($pending)
                <div class="rounded-xl bg-info-50 p-4 text-sm text-info-700 dark:bg-info-950 dark:text-info-300" data-status="pending">
                    {{ __('incubator.pending_notice', ['stage' => $pending->stage->getLabel()]) }}
                </div>
            @elseif ($lastReviewed && $lastReviewed->status === \App\Enums\StageSubmissionStatus::Returned && $lastReviewed->stage === $journey->stage)
                <div class="rounded-xl bg-warning-50 p-4 text-sm text-warning-700 dark:bg-warning-950 dark:text-warning-300" data-status="returned">
                    <p class="font-semibold">{{ __('incubator.returned_notice', ['stage' => $lastReviewed->stage->getLabel()]) }}</p>
                    <p>{{ $lastReviewed->review_note }}</p>
                </div>
            @endif

            <x-filament::section :heading="__('incubator.sections.canvas')">
                <x-slot name="afterHeader">
                    @if ($journey->latestCanvas)
                        <x-filament::badge color="gray">{{ __('incubator.canvas.version', ['version' => $journey->latestCanvas->version]) }}</x-filament::badge>
                    @endif
                </x-slot>
                @include('filament.incubator.partials.canvas', ['canvas' => $journey->latestCanvas])
            </x-filament::section>

            <div class="grid gap-6 lg:grid-cols-2">
                <x-filament::section :heading="__('incubator.sections.submissions')">
                    @include('filament.incubator.partials.submissions', ['submissions' => $submissions, 'reviewable' => false])
                </x-filament::section>

                <x-filament::section :heading="__('incubator.sections.feedback')">
                    @include('filament.incubator.partials.feedback', ['feedback' => $journey->feedback])
                </x-filament::section>
            </div>

            @if ($results->isNotEmpty())
                <x-filament::section :heading="__('incubator.sections.pitch_results')">
                    <ul role="list" class="divide-y divide-gray-950/5 dark:divide-white/10">
                        @foreach ($results as $entry)
                            <li wire:key="result-{{ $entry->uuid }}" class="flex flex-wrap items-center gap-2 py-3 text-sm">
                                <span class="font-medium text-gray-950 dark:text-white">{{ $entry->pitchDay?->title }}</span>
                                <span class="text-gray-500 dark:text-gray-400">{{ $entry->pitchDay?->held_on->isoFormat('LL') }}</span>
                                @if ($entry->rank !== null)
                                    <x-filament::badge :color="$entry->is_winner ? 'success' : 'gray'" :icon="$entry->is_winner ? Heroicon::OutlinedTrophy : null">
                                        {{ __('incubator.rank', ['rank' => $entry->rank]) }}
                                    </x-filament::badge>
                                    <span class="text-gray-600 dark:text-gray-400">{{ __('incubator.average', ['total' => $entry->average_score]) }}</span>
                                @else
                                    <x-filament::badge color="gray">{{ __('incubator.unranked') }}</x-filament::badge>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </x-filament::section>
            @endif
        </div>
    @endif
</x-filament-panels::page>

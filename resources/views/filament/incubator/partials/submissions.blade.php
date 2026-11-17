{{--
    Stage submissions of a journey, newest first, with private evidence links and the review. Expects $submissions;
    $reviewable (bool) renders the approve / return actions of the page for pending ones.
--}}
@if ($submissions->isEmpty())
    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('incubator.empty_submissions') }}</p>
@else
    <ul role="list" class="divide-y divide-gray-950/5 dark:divide-white/10">
        @foreach ($submissions as $submission)
            <li wire:key="submission-{{ $submission->uuid }}" data-submission="{{ $submission->uuid }}" class="flex flex-col gap-2 py-3">
                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::badge color="gray">{{ $submission->stage->getLabel() }}</x-filament::badge>
                    <x-filament::badge :color="$submission->status->getColor()">{{ $submission->status->getLabel() }}</x-filament::badge>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $submission->created_at?->isoFormat('LLL') }}</span>
                </div>
                <p class="text-sm break-words text-gray-950 dark:text-white">{!! nl2br(e($submission->notes)) !!}</p>

                @if ($submission->media->isNotEmpty())
                    <ul role="list" class="flex flex-wrap gap-2">
                        @foreach ($submission->media as $file)
                            <li wire:key="evidence-{{ $file->uuid }}">
                                <x-filament::link :href="route('incubator.files.show', ['media' => $file->uuid])" :icon="\Filament\Support\Icons\Heroicon::OutlinedPaperClip" size="sm" target="_blank">
                                    {{ $file->file_name }}
                                </x-filament::link>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if (filled($submission->review_note))
                    <p class="rounded-lg bg-gray-50 p-2 text-sm text-gray-700 dark:bg-white/5 dark:text-gray-300">
                        <span class="font-semibold">{{ __('incubator.fields.review_note') }}:</span>
                        {{ $submission->review_note }}
                    </p>
                @endif

                @if (($reviewable ?? false) && $submission->isPending())
                    <div class="flex flex-wrap gap-2">
                        {{ ($this->approveStageAction)(['submission' => $submission->uuid]) }}
                        {{ ($this->returnStageAction)(['submission' => $submission->uuid]) }}
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif

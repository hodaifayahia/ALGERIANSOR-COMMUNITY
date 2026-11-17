{{--
    App\Filament\Shared\Pages\Incubator\MenteeJourney (Phase 7 contract §8.1): a mentee's journey for the mentor —
    stepper, latest canvas (versions in the header slide-over), submissions with approve / return, feedback thread.
    Owner: p7-mfi.
--}}
@php
    $journey = $this->getJourney();
    $journey->loadMissing(['student', 'latestCanvas', 'feedback.author', 'feedback.canvas']);
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <x-filament::section>
            <div class="flex flex-col gap-4">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span class="font-semibold text-gray-950 dark:text-white">{{ $journey->student?->display_name }}</span>
                    @if ($journey->is_social_enterprise)
                        <x-filament::badge color="success">{{ __('incubator.fields.is_social_enterprise') }}</x-filament::badge>
                    @endif
                </div>
                @if (filled($journey->tagline))
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $journey->tagline }}</p>
                @endif
                @include('filament.incubator.partials.stepper', ['journey' => $journey])
            </div>
        </x-filament::section>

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
                @include('filament.incubator.partials.submissions', ['submissions' => $this->submissions(), 'reviewable' => true])
            </x-filament::section>

            <x-filament::section :heading="__('incubator.sections.feedback')">
                @include('filament.incubator.partials.feedback', ['feedback' => $journey->feedback])
            </x-filament::section>
        </div>
    </div>
</x-filament-panels::page>

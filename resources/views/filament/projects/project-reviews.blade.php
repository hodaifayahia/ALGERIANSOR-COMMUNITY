{{--
    App\Filament\Shared\Pages\Projects\ProjectReviews (Phase 7 contract §8.1): the teacher's assigned reviews, pending
    first. Owner: p7-srfp.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $reviews = $this->reviews();
@endphp

<x-filament-panels::page>
    @if ($reviews->isEmpty())
        <x-asr.empty-state
            :icon="Heroicon::OutlinedClipboardDocumentCheck"
            :heading="__('projects.reviews.empty.heading')"
            :description="__('projects.reviews.empty.description')"
        />
    @else
        <ul role="list" class="divide-y divide-gray-950/5 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:divide-white/10 dark:bg-gray-900 dark:ring-white/10">
            @foreach ($reviews as $review)
                <li wire:key="review-{{ $review->uuid }}">
                    <a href="{{ $this->reviewUrl($review) }}" class="flex flex-col gap-2 p-4 transition hover:bg-gray-50 focus-visible:bg-gray-50 focus-visible:outline-none sm:flex-row sm:items-center sm:justify-between dark:hover:bg-white/5 dark:focus-visible:bg-white/5">
                        <div class="flex min-w-0 flex-col gap-1">
                            <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $review->project?->title }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('projects.reviews.assigned_on', ['date' => $review->created_at?->isoFormat('LL')]) }}</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($review->project)
                                <x-filament::badge :color="$review->project->status->getColor()">{{ $review->project->status->getLabel() }}</x-filament::badge>
                            @endif
                            @if ($review->isSubmitted())
                                <x-filament::badge color="success">{{ __('projects.reviews.submitted') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="warning">{{ __('projects.reviews.pending') }}</x-filament::badge>
                            @endif
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</x-filament-panels::page>

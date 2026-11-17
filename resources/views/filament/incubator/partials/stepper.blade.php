{{-- Horizontal stage stepper of an MFI journey (current stage highlighted, launched state). Expects $journey. --}}
@php
    use App\Enums\MfiStage;
@endphp

<ol role="list" class="flex flex-wrap gap-2" aria-label="{{ __('incubator.sections.stages') }}">
    @foreach (MfiStage::cases() as $stage)
        @php
            $done = $journey->isLaunched() || $stage->position() < $journey->stage->position();
            $current = ! $journey->isLaunched() && $stage === $journey->stage;
        @endphp
        <li
            wire:key="stage-{{ $stage->value }}"
            data-stage="{{ $stage->value }}"
            @if ($current) aria-current="step" @endif
            @class([
                'flex items-center gap-2 rounded-full px-3 py-1.5 text-sm font-medium',
                'bg-primary-600 text-white' => $current,
                'bg-success-50 text-success-700 dark:bg-success-950 dark:text-success-300' => $done,
                'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400' => ! $current && ! $done,
            ])
        >
            <x-filament::icon :icon="$done ? \Filament\Support\Icons\Heroicon::OutlinedCheckCircle : $stage->getIcon()" class="h-4 w-4" />
            <span>{{ $stage->position() }}. {{ $stage->getLabel() }}</span>
        </li>
    @endforeach

    @if ($journey->isLaunched())
        <li class="flex items-center gap-2 rounded-full bg-success-600 px-3 py-1.5 text-sm font-medium text-white">
            <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedRocketLaunch" class="h-4 w-4" />
            <span>{{ __('incubator.launched_on', ['date' => $journey->launched_at?->isoFormat('LL')]) }}</span>
        </li>
    @endif
</ol>

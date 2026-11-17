{{-- Every canvas version, newest first (read-only slide-over). Expects $canvases. --}}
<div class="flex flex-col gap-6">
    @foreach ($canvases as $version)
        <section wire:key="canvas-version-{{ $version->id }}" class="flex flex-col gap-3">
            <div class="flex flex-wrap items-center gap-2">
                <x-filament::badge color="gray">{{ __('incubator.canvas.version', ['version' => $version->version]) }}</x-filament::badge>
                <span class="text-sm text-gray-600 dark:text-gray-400">{{ $version->created_at?->isoFormat('LLL') }}</span>
            </div>
            @include('filament.incubator.partials.canvas', ['canvas' => $version])
        </section>
    @endforeach
</div>

{{-- One Lean Canvas version as a read-only 9-block grid (3 columns on desktop, 1 on mobile). Expects $canvas (LeanCanvas|null). --}}
@if ($canvas === null)
    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('incubator.canvas.empty') }}</p>
@else
    <div class="grid gap-3 lg:grid-cols-3">
        @foreach ($canvas->blocks() as $block => $value)
            <div wire:key="canvas-{{ $canvas->id }}-{{ $block }}" data-block="{{ $block }}" class="flex flex-col gap-1 rounded-lg border border-gray-200 p-3 dark:border-white/10">
                <p class="text-xs font-semibold text-gray-500 dark:text-gray-400">{{ __('incubator.canvas.blocks.'.$block) }}</p>
                @if (filled($value))
                    <p class="text-sm break-words text-gray-950 dark:text-white">{!! nl2br(e($value)) !!}</p>
                @else
                    <p class="text-sm text-gray-400 dark:text-gray-500">—</p>
                @endif
            </div>
        @endforeach
    </div>
@endif

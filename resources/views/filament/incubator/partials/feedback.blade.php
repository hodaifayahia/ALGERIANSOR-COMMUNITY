{{-- The mentor feedback thread of a journey, newest first. Expects $feedback. --}}
@if ($feedback->isEmpty())
    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('incubator.empty_feedback') }}</p>
@else
    <ul role="list" class="flex flex-col gap-3">
        @foreach ($feedback as $item)
            <li wire:key="feedback-{{ $item->uuid }}" class="flex flex-col gap-1 rounded-lg bg-gray-50 p-3 dark:bg-white/5">
                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <span class="font-semibold text-gray-700 dark:text-gray-200">{{ $item->author?->display_name ?? __('incubator.former_member') }}</span>
                    <span>{{ $item->created_at?->isoFormat('LLL') }}</span>
                    @if ($item->canvas)
                        <x-filament::badge color="gray" size="sm">{{ __('incubator.canvas.version', ['version' => $item->canvas->version]) }}</x-filament::badge>
                    @endif
                </div>
                <p class="text-sm break-words text-gray-950 dark:text-white">{!! nl2br(e($item->body)) !!}</p>
            </li>
        @endforeach
    </ul>
@endif

{{--
    App\Filament\Shared\Pages\Events\EventCheckIn (Phases 5-6 contract §8.1): ticket code form (prefilled from the QR
    redirect), result banner, then checked-in and expected members with undo. Mobile-first. Owner: p6-events.
--}}
@php
    $lists = $this->lists();
    $total = $lists['checked']->count() + $lists['expected']->count();
@endphp

<x-filament-panels::page>
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
        <x-filament::section :heading="__('events.check_in.heading')" :description="__('events.check_in.help')">
            <form wire:submit="checkIn" class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <label for="check-in-code" class="mb-1 block text-sm font-medium text-gray-950 dark:text-white">{{ __('models.attributes.ticket_code') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input
                            id="check-in-code"
                            type="text"
                            dir="ltr"
                            autocomplete="off"
                            autocapitalize="off"
                            spellcheck="false"
                            maxlength="64"
                            wire:model="code"
                            required
                        />
                    </x-filament::input.wrapper>
                </div>
                <x-filament::button type="submit" size="lg">{{ __('events.check_in.confirm') }}</x-filament::button>
            </form>

            <div aria-live="polite" class="mt-4">
                @if ($this->resultMessage)
                    <div
                        role="status"
                        @class([
                            'rounded-xl p-4 text-sm font-medium ring-1',
                            'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-400/10 dark:text-success-300' => $this->resultTone === 'success',
                            'bg-danger-50 text-danger-700 ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-300' => $this->resultTone !== 'success',
                        ])
                    >
                        {{ $this->resultMessage }}
                    </div>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section :heading="__('events.check_in.progress', ['checked' => $lists['checked']->count(), 'total' => $total])">
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <h3 class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">{{ __('events.check_in.checked') }}</h3>
                    <ul role="list" class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($lists['checked'] as $registration)
                            <li wire:key="checked-{{ $registration->uuid }}" class="flex items-center justify-between gap-3 py-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-950 dark:text-white">{{ $registration->user?->display_name ?? __('events.common.deleted_member') }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $registration->checked_in_at?->format('H:i') }}</p>
                                </div>
                                <x-filament::button
                                    color="gray"
                                    size="xs"
                                    wire:click="undoCheckIn('{{ $registration->uuid }}')"
                                    wire:confirm="{{ __('events.check_in.undo_confirm') }}"
                                >
                                    {{ __('events.actions.undo_check_in') }}
                                </x-filament::button>
                            </li>
                        @empty
                            <li class="py-2 text-sm text-gray-500 dark:text-gray-400">{{ __('events.check_in.none_checked') }}</li>
                        @endforelse
                    </ul>
                </div>
                <div>
                    <h3 class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">{{ __('events.check_in.expected') }}</h3>
                    <ul role="list" class="divide-y divide-gray-100 dark:divide-white/5">
                        @forelse ($lists['expected'] as $registration)
                            <li wire:key="expected-{{ $registration->uuid }}" class="py-2 text-sm text-gray-700 dark:text-gray-300">
                                {{ $registration->user?->display_name ?? __('events.common.deleted_member') }}
                            </li>
                        @empty
                            <li class="py-2 text-sm text-gray-500 dark:text-gray-400">{{ __('events.check_in.none_expected') }}</li>
                        @endforelse
                    </ul>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>

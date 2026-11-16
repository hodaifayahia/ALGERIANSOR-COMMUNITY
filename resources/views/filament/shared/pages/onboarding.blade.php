{{--
    App\Filament\Shared\Pages\Onboarding: the first-login wizard, in Filament's simple (focused) layout.
--}}
<x-filament-panels::page.simple>
    <div class="flex flex-col gap-6">
        <div
            class="flex flex-col gap-3 rounded-card bg-sand-50 px-4 py-3 ring-1 ring-gray-950/5 sm:flex-row sm:items-center sm:justify-between dark:bg-white/5 dark:ring-white/10"
        >
            <p class="text-sm leading-relaxed text-gray-700 dark:text-gray-200">
                <span class="font-semibold text-gray-950 dark:text-white">
                    {{ __('onboarding.welcome.greeting', ['name' => $member->display_name]) }}
                </span>
                <span>{{ __('onboarding.welcome.duration') }}</span>
            </p>

            <div class="shrink-0">
                {{ $this->skipAction }}
            </div>
        </div>

        {{ $this->form }}
    </div>
</x-filament-panels::page.simple>

{{--
    App\Filament\Partner\Widgets\PartnerWelcome — the partner's organisation at a glance.
    Variables: $organization (Organization), $logoUrl, $initials, $startedAt, $profileUrl.
--}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-widgets::widget class="asr-partner-welcome h-full">
    <x-asr.card
        class="h-full"
        :heading="__('partners.dashboard.welcome.heading')"
        :description="__('partners.dashboard.welcome.description')"
        :icon="Heroicon::OutlinedBuildingOffice2"
    >
        <div class="flex items-center gap-4">
            @if (filled($logoUrl))
                <img
                    src="{{ $logoUrl }}"
                    alt="{{ __('partners.dashboard.welcome.logo_alt', ['organization' => $organization->name]) }}"
                    width="64"
                    height="64"
                    class="size-16 shrink-0 rounded-xl bg-white object-contain p-1 ring-1 ring-gray-950/5 dark:bg-gray-800 dark:ring-white/10"
                />
            @else
                <span
                    class="flex size-16 shrink-0 items-center justify-center rounded-xl bg-primary-600 text-xl font-semibold text-white"
                    aria-hidden="true"
                >
                    {{ $initials }}
                </span>
            @endif

            <div class="flex min-w-0 flex-col gap-1">
                <p class="text-lg font-semibold leading-snug text-gray-950 dark:text-white">{{ $organization->name }}</p>

                <div class="flex flex-wrap items-center gap-2">
                    <x-filament::badge color="gray">{{ $organization->type->getLabel() }}</x-filament::badge>

                    @if ($organization->tier !== null)
                        <x-filament::badge :color="$organization->tier->getColor()">{{ $organization->tier->getLabel() }}</x-filament::badge>
                    @endif
                </div>
            </div>
        </div>

        <dl class="grid gap-4 sm:grid-cols-2">
            <div class="flex flex-col gap-1">
                <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('partners.dashboard.welcome.public_listing') }}</dt>
                <dd class="flex items-start gap-1.5 text-sm text-gray-950 dark:text-white">
                    <x-filament::icon
                        :icon="$organization->is_public ? Heroicon::OutlinedEye : Heroicon::OutlinedEyeSlash"
                        :size="IconSize::Small"
                        @class([
                            'mt-0.5 shrink-0',
                            'text-secondary-600 dark:text-secondary-400' => $organization->is_public,
                            'text-gray-500 dark:text-gray-400' => ! $organization->is_public,
                        ])
                    />
                    <span>{{ $organization->is_public ? __('partners.dashboard.welcome.public_yes') : __('partners.dashboard.welcome.public_no') }}</span>
                </dd>
            </div>

            <div class="flex flex-col gap-1">
                <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('models.attributes.partnership_started_at') }}</dt>
                <dd class="text-sm text-gray-950 dark:text-white">{{ $startedAt ?? __('partners.common.not_set') }}</dd>
            </div>
        </dl>

        <x-slot name="footer">
            <a
                href="{{ $profileUrl }}"
                class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:text-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-300 dark:hover:text-primary-200"
            >
                {{ __('partners.dashboard.welcome.edit') }}
                <x-filament::icon :icon="Heroicon::ArrowRight" :size="IconSize::Small" class="rtl:-scale-x-100" />
            </a>
        </x-slot>
    </x-asr.card>
</x-filament-widgets::widget>

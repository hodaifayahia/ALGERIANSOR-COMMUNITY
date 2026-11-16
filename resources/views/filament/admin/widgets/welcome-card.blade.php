{{--
    Welcome card of the admin dashboard for members who do not manage accounts (media and communication cell).
    Variables: $user, $isMediaCell, $profileUrl, $securityUrl.
--}}
@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-widgets::widget class="asr-welcome-card">
    <x-filament::section
        :icon="Heroicon::OutlinedMegaphone"
        icon-color="primary"
        :heading="__('admin.widgets.welcome.heading', ['name' => filament()->getUserName($user)])"
        :description="$isMediaCell ? __('admin.widgets.welcome.media_cell_intro') : __('admin.widgets.welcome.intro')"
    >
        <div class="flex flex-col gap-6 sm:flex-row sm:items-start">
            <x-filament-panels::avatar.user
                size="lg"
                :user="$user"
                loading="lazy"
                class="shrink-0"
            />

            <div class="flex flex-1 flex-col gap-4">
                @if ($isMediaCell)
                    <div class="flex flex-col gap-2">
                        <h3 class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ __('admin.widgets.welcome.coming_heading') }}
                        </h3>

                        <ul class="flex list-disc flex-col gap-1 ps-5 text-sm text-gray-600 dark:text-gray-300">
                            <li>{{ __('admin.widgets.welcome.coming_news') }}</li>
                            <li>{{ __('admin.widgets.welcome.coming_albums') }}</li>
                            <li>{{ __('admin.widgets.welcome.coming_newsletter') }}</li>
                        </ul>
                    </div>
                @endif

                <p class="text-sm text-gray-600 dark:text-gray-300">
                    {{ __('admin.widgets.welcome.account_hint') }}
                </p>

                <div class="flex flex-wrap gap-3">
                    @if (filled($profileUrl))
                        <x-filament::button
                            tag="a"
                            :href="$profileUrl"
                            :icon="Heroicon::OutlinedUserCircle"
                        >
                            {{ __('admin.widgets.welcome.profile') }}
                        </x-filament::button>
                    @endif

                    <x-filament::button
                        tag="a"
                        :href="$securityUrl"
                        color="gray"
                        :icon="Heroicon::OutlinedShieldCheck"
                    >
                        {{ __('admin.widgets.welcome.security') }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>

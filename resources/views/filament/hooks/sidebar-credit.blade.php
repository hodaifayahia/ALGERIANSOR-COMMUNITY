{{--
    Discreet partnership credit at the foot of the panel sidebar (render hook panels::sidebar.footer),
    hidden while the sidebar is collapsed to icons. Screen readers hear a sentence instead of the "×".
--}}
<div
    @if (filament()->isSidebarCollapsibleOnDesktop())
        x-show="$store.sidebar.isOpen"
    @endif
    class="asr-sidebar-credit"
>
    <x-brand.mark :decorative="true" class="size-7" />

    <p class="asr-sidebar-credit-text">
        <span aria-hidden="true">
            {{ __('branding.credit.university') }}
            <span class="text-gray-500 dark:text-gray-400">×</span>
            <bdi>{{ __('branding.credit.community') }}</bdi>
        </span>
        <span class="sr-only">{{ __('branding.credit.spoken') }}</span>
    </p>
</div>

{{-- Privacy note under the photo upload of the onboarding wizard. --}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;
@endphp

<p
    class="mx-auto flex max-w-xl items-start gap-2 rounded-xl bg-sand-50 p-3 text-xs leading-relaxed text-gray-600 ring-1 ring-gray-950/5 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10"
>
    <x-filament::icon
        :icon="Heroicon::OutlinedLockClosed"
        :size="IconSize::Small"
        class="mt-0.5 shrink-0 text-secondary-700 dark:text-secondary-300"
    />

    <span>{{ __('onboarding.steps.photo.privacy_note') }}</span>
</p>

{{--
    App\Filament\Shared\Pages\Notifications\NotificationSettings (Phases 5-6 contract §8.1). Owner: p5-notifications.
    E-mail choice per notification category, and the teachers' open inbox.
--}}
<x-filament-panels::page>
    <form wire:submit="save" class="flex flex-col gap-6">
        {{ $this->form }}

        <div class="flex justify-start">
            <x-filament::button type="submit">
                {{ __('notifications.settings.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>

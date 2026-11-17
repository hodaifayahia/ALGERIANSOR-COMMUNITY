{{--
    App\Filament\Shared\Pages\Talents\MyTalentProfile (Phase 8 contract §8.1, ADR P8-B). Owner: p8-talents.
    The student's own talent profile form.
--}}
<x-filament-panels::page>
    <form wire:submit="save" class="flex flex-col gap-6">
        {{ $this->form }}

        <div class="flex justify-start">
            <x-filament::button type="submit">
                {{ __('talents.form.save') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>

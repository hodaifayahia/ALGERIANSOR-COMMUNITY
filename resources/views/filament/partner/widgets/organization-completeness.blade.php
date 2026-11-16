{{--
    App\Filament\Partner\Widgets\OrganizationCompleteness — how complete the organisation's profile is.
    Variables: $checklist (items, completed, total, percentage), $profileUrl.
--}}
@php
    use Filament\Support\Icons\Heroicon;
@endphp

<x-filament-widgets::widget class="asr-organization-completeness h-full">
    <x-asr.card
        class="h-full"
        :heading="__('partners.dashboard.completeness.heading')"
        :description="__('partners.dashboard.completeness.description')"
        :icon="Heroicon::OutlinedClipboardDocumentCheck"
        icon-color="secondary"
    >
        @if ($checklist !== null)
            <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-start">
                <x-asr.progress-ring
                    :value="$checklist['percentage']"
                    :label="__('partners.dashboard.completeness.ring_label')"
                    :caption="__('partners.dashboard.completeness.ring_caption', ['done' => $checklist['completed'], 'total' => $checklist['total']])"
                />

                <x-asr.checklist
                    class="w-full min-w-0 flex-1"
                    :items="$checklist['items']"
                    :done-label="__('partners.dashboard.completeness.status.done')"
                    :pending-label="__('partners.dashboard.completeness.status.pending')"
                    :optional-label="__('partners.dashboard.completeness.status.optional')"
                />
            </div>
        @endif
    </x-asr.card>
</x-filament-widgets::widget>

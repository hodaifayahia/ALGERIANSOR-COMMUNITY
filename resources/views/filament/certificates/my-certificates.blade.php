{{--
    App\Filament\Shared\Pages\Certificates\MyCertificates (Phase 8 contract §8.1, ADR P8-K). Owner: p8-talents.
    The member's certificates with print and copyable verification links.
--}}
@php
    use App\Enums\CertificateStatus;
    use Filament\Support\Icons\Heroicon;

    $certificates = $this->certificates();
@endphp

<x-filament-panels::page>
    @if ($certificates->isEmpty())
        <x-asr.empty-state
            :icon="Heroicon::OutlinedDocumentCheck"
            :heading="__('certificates.mine.empty')"
            :description="__('certificates.mine.empty_help')"
        />
    @else
        <ul role="list" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($certificates as $certificate)
                @php
                    $status = $certificate->status();
                    $verifyUrl = $certificate->verifyUrl();
                @endphp
                <li wire:key="certificate-{{ $certificate->uuid }}" data-certificate="{{ $certificate->uuid }}" class="flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::badge color="gray">{{ $certificate->type->getLabel() }}</x-filament::badge>
                        <x-filament::badge :color="$status->getColor()">{{ $status->getLabel() }}</x-filament::badge>
                    </div>
                    <p class="text-base font-semibold text-gray-950 dark:text-white">{{ $certificate->title }}</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('certificates.mine.issued_on', ['date' => $certificate->issued_at->isoFormat('LL')]) }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400"><span dir="ltr" class="font-mono">{{ $certificate->code }}</span></p>

                    @if ($status === CertificateStatus::Valid)
                        <div class="mt-auto flex flex-wrap items-center gap-2">
                            <x-filament::button
                                size="sm"
                                tag="a"
                                :href="$certificate->printUrl()"
                                target="_blank"
                                rel="noopener"
                                :icon="Heroicon::OutlinedPrinter"
                            >
                                {{ __('certificates.mine.print') }}
                            </x-filament::button>
                            <x-filament::button
                                size="sm"
                                color="gray"
                                :icon="Heroicon::OutlinedLink"
                                x-data="{ copied: false }"
                                x-on:click="navigator.clipboard.writeText(@js($verifyUrl)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                            >
                                <span x-show="! copied">{{ __('certificates.mine.copy_link') }}</span>
                                <span x-show="copied" x-cloak>{{ __('certificates.mine.copied') }}</span>
                            </x-filament::button>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-filament-panels::page>

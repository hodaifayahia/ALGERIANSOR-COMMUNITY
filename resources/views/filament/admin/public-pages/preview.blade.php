{{--
    App\Filament\Admin\Resources\PublicPages\Pages\PreviewPublicPage — the signed preview of a public page in an
    iframe, with locale, width and hero-variant switchers (contract §9.2). The preview itself is noindex.
--}}
@php
    $url = $this->previewUrl();
    $switchers = [
        'locale' => ['options' => $this->locales(), 'current' => $previewLocale, 'method' => 'setPreviewLocale'],
        'width' => ['options' => $this->widths(), 'current' => $previewWidth, 'method' => 'setPreviewWidth'],
        'variant' => ['options' => $this->variants(), 'current' => $previewVariant, 'method' => 'setPreviewVariant'],
    ];
@endphp

<x-filament-panels::page>
    <x-filament::section :description="__('pages.preview.expires', ['minutes' => \App\Filament\Admin\Resources\PublicPages\Pages\PreviewPublicPage::LINK_MINUTES])">
        <div class="flex flex-wrap gap-6">
            @foreach ($switchers as $name => $switcher)
                <div role="group" aria-labelledby="preview-{{ $name }}-label" class="flex flex-col gap-2" data-preview-switcher="{{ $name }}">
                    <span id="preview-{{ $name }}-label" class="text-sm font-medium text-gray-950 dark:text-white">{{ __('pages.preview.'.$name) }}</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($switcher['options'] as $value => $label)
                            <x-filament::button
                                size="sm"
                                :color="(string) $switcher['current'] === (string) $value ? 'primary' : 'gray'"
                                :outlined="(string) $switcher['current'] !== (string) $value"
                                :aria-pressed="(string) $switcher['current'] === (string) $value ? 'true' : 'false'"
                                wire:click="{{ $switcher['method'] }}('{{ $value }}')"
                            >
                                {{ $label }}
                            </x-filament::button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </x-filament::section>

    <div style="display: flex; justify-content: center; overflow-x: auto;">
        <iframe
            wire:key="preview-{{ $previewLocale }}-{{ $previewWidth }}-{{ $previewVariant }}"
            src="{{ $url }}"
            title="{{ __('pages.preview.frame_title', ['page' => $this->getRecord()->key->getLabel()]) }}"
            data-preview-width="{{ $previewWidth }}"
            style="width: {{ $previewWidth }}px; max-width: 100%; height: 80vh; border: 1px solid rgba(127, 127, 127, 0.35); border-radius: 0.75rem; background: #fff;"
            loading="lazy"
            referrerpolicy="same-origin"
        ></iframe>
    </div>
</x-filament-panels::page>

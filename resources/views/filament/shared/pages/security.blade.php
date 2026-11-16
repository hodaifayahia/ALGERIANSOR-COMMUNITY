{{--
    App\Filament\Shared\Pages\Security: two-factor authentication management (B2).
    View data: $state (disabled|pending|enabled), $isRequired, $qrCodeSvg, $setupKey, $recoveryCodes.
--}}
@php
    use App\Filament\Shared\Pages\Security;
    use Filament\Support\Icons\Heroicon;

    $statusColor = match ($state) {
        Security::STATE_ENABLED => 'success',
        Security::STATE_PENDING => 'warning',
        default => 'gray',
    };
@endphp

<x-filament-panels::page>
    @if ($isRequired && $state !== Security::STATE_ENABLED)
        <x-filament::callout
            color="warning"
            :icon="Heroicon::OutlinedExclamationTriangle"
            :heading="__('account.security.two_factor.required.heading')"
            :description="__('account.security.two_factor.required.description')"
            role="alert"
        />
    @endif

    <x-filament::section
        :icon="Heroicon::OutlinedShieldCheck"
        icon-color="primary"
        :heading="__('account.security.two_factor.heading')"
        :description="__('account.security.two_factor.description')"
    >
        <x-slot name="afterHeader">
            <div class="flex flex-wrap items-center gap-2">
                <span class="sr-only">{{ __('account.security.two_factor.status.label') }}:</span>
                <x-filament::badge :color="$statusColor">
                    {{ __('account.security.two_factor.status.'.$state) }}
                </x-filament::badge>

                @if ($isRequired)
                    <x-filament::badge color="warning" :icon="Heroicon::OutlinedLockClosed">
                        {{ __('account.security.two_factor.required.badge') }}
                    </x-filament::badge>
                @endif
            </div>
        </x-slot>

        <div class="flex flex-col gap-6">
            <p class="text-sm font-medium text-gray-950 dark:text-white" role="status">
                {{ __('account.security.two_factor.state.'.$state) }}
            </p>

            @if ($state === Security::STATE_DISABLED)
                <div class="flex flex-col gap-2 text-sm text-gray-600 dark:text-gray-300">
                    @unless ($isRequired)
                        <p>{{ __('account.security.two_factor.recommended') }}</p>
                    @endunless

                    <p>{{ __('account.security.two_factor.apps') }}</p>
                </div>

                <div class="flex flex-wrap gap-3">
                    {{ $this->enableTwoFactorAction }}
                </div>
            @elseif ($state === Security::STATE_PENDING)
                <div class="flex flex-col gap-4">
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                        {{ __('account.security.two_factor.setup.heading') }}
                    </h3>

                    <ol class="flex list-decimal flex-col gap-2 ps-5 text-sm text-gray-700 dark:text-gray-200">
                        <li>{{ __('account.security.two_factor.setup.step_scan') }}</li>
                        <li>{{ __('account.security.two_factor.setup.step_key') }}</li>
                        <li>{{ __('account.security.two_factor.setup.step_confirm') }}</li>
                    </ol>

                    {{-- Null while an administrator is signed in as the member: the secret is never shown to them. --}}
                    @if (filled($setupKey))
                    <div class="flex flex-col items-start gap-6 sm:flex-row sm:items-center">
                        {{-- White plate in both themes: QR scanners need dark modules on a light background. --}}
                        <div
                            class="shrink-0 rounded-xl bg-white p-3 shadow-sm ring-1 ring-gray-950/10"
                            role="img"
                            aria-label="{{ __('account.security.two_factor.setup.qr_label') }}"
                        >
                            {!! $qrCodeSvg !!}
                        </div>

                        <div
                            class="flex min-w-0 flex-col gap-2"
                            x-data="{ copied: false }"
                        >
                            <span class="text-sm font-medium text-gray-950 dark:text-white" id="two-factor-setup-key-label">
                                {{ __('account.security.two_factor.setup.key_label') }}
                            </span>

                            <code
                                dir="ltr"
                                aria-labelledby="two-factor-setup-key-label"
                                class="break-all rounded-lg bg-gray-50 px-3 py-2 font-mono text-sm tracking-wider text-gray-950 ring-1 ring-gray-950/10 dark:bg-white/5 dark:text-white dark:ring-white/10"
                            >{{ $setupKey }}</code>

                            <div>
                                <x-filament::button
                                    color="gray"
                                    size="sm"
                                    :icon="Heroicon::OutlinedClipboardDocument"
                                    x-on:click="window.navigator.clipboard.writeText({{ \Illuminate\Support\Js::from(str_replace(' ', '', (string) $setupKey)) }}).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                                >
                                    <span x-show="! copied">{{ __('account.security.two_factor.copy_key') }}</span>
                                    <span x-show="copied" x-cloak>{{ __('account.security.two_factor.copied') }}</span>
                                </x-filament::button>
                            </div>

                            <span class="sr-only" aria-live="polite" x-text="copied ? {{ \Illuminate\Support\Js::from(__('account.security.two_factor.copied')) }} : ''"></span>
                        </div>
                    </div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-3">
                    {{ $this->confirmTwoFactorAction }}
                    {{ $this->cancelTwoFactorSetupAction }}
                </div>
            @else
                <div class="flex flex-col gap-3">
                    <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                        {{ __('account.security.two_factor.recovery.heading') }}
                    </h3>

                    <p class="text-sm text-gray-600 dark:text-gray-300">
                        {{ __('account.security.two_factor.recovery.description') }}
                    </p>

                    @if ($recoveryCodes !== [])
                        <x-filament::callout
                            color="warning"
                            :icon="Heroicon::OutlinedExclamationTriangle"
                            :description="__('account.security.two_factor.recovery.warning')"
                        />

                        <div x-data="{ copied: false }" class="flex flex-col gap-3">
                            <ul
                                role="list"
                                dir="ltr"
                                aria-label="{{ __('account.security.two_factor.recovery.list_label') }}"
                                class="grid grid-cols-1 gap-2 rounded-xl bg-gray-50 p-4 font-mono text-sm text-gray-950 ring-1 ring-gray-950/10 sm:grid-cols-2 dark:bg-white/5 dark:text-white dark:ring-white/10"
                            >
                                @foreach ($recoveryCodes as $code)
                                    <li><code>{{ $code }}</code></li>
                                @endforeach
                            </ul>

                            <div class="flex flex-wrap gap-3">
                                <x-filament::button
                                    color="gray"
                                    size="sm"
                                    :icon="Heroicon::OutlinedClipboardDocumentList"
                                    x-on:click="window.navigator.clipboard.writeText({{ \Illuminate\Support\Js::from(implode(PHP_EOL, $recoveryCodes)) }}).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                                >
                                    <span x-show="! copied">{{ __('account.security.two_factor.copy_codes') }}</span>
                                    <span x-show="copied" x-cloak>{{ __('account.security.two_factor.copied') }}</span>
                                </x-filament::button>

                                {{ $this->hideRecoveryCodesAction }}
                            </div>

                            <span class="sr-only" aria-live="polite" x-text="copied ? {{ \Illuminate\Support\Js::from(__('account.security.two_factor.copied')) }} : ''"></span>
                        </div>
                    @else
                        <p class="text-sm text-gray-600 dark:text-gray-300">
                            {{ __('account.security.two_factor.recovery.hidden') }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap gap-3">
                    {{ $this->showRecoveryCodesAction }}
                    {{ $this->regenerateRecoveryCodesAction }}
                    {{ $this->disableTwoFactorAction }}
                </div>
            @endif
        </div>
    </x-filament::section>
</x-filament-panels::page>

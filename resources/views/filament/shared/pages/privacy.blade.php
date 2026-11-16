{{--
    App\Filament\Shared\Pages\Privacy — consents, data download and account deletion (Law 18-07).
--}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;

    $formatDate = static fn ($date): ?string => $date?->isoFormat('LL');
    $visibility = $member->profile?->visibility;
@endphp

<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex min-w-0 flex-col gap-6 lg:col-span-2">
            <x-asr.card
                :heading="__('privacy.consents.heading')"
                :description="filled($consentVersion) ? __('privacy.consents.description') : __('privacy.consents.description_missing')"
                :icon="Heroicon::OutlinedDocumentCheck"
                icon-color="secondary"
            >
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div class="flex flex-col gap-0.5 rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                        <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('privacy.consents.privacy_policy') }}</dt>
                        <dd class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $formatDate($member->privacy_consent_at) ?? __('privacy.consents.not_recorded') }}
                        </dd>
                    </div>

                    <div class="flex flex-col gap-0.5 rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                        <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('privacy.consents.terms') }}</dt>
                        <dd class="text-sm font-semibold text-gray-950 dark:text-white">
                            {{ $formatDate($member->terms_accepted_at) ?? __('privacy.consents.not_recorded') }}
                        </dd>
                    </div>

                    <div class="flex flex-col gap-0.5 rounded-xl bg-gray-50 p-3 dark:bg-white/5">
                        <dt class="text-xs font-medium text-gray-600 dark:text-gray-400">{{ __('privacy.consents.version') }}</dt>
                        <dd class="text-sm font-semibold text-gray-950 dark:text-white" dir="ltr">
                            {{ $consentVersion ?? __('privacy.consents.not_recorded') }}
                        </dd>
                    </div>
                </dl>

                @if (filled($consentVersion) && $consentVersion !== $currentConsentVersion)
                    <x-filament::callout
                        color="info"
                        :icon="Heroicon::OutlinedInformationCircle"
                        :heading="__('privacy.consents.newer_version.heading')"
                        :description="__('privacy.consents.newer_version.description', ['version' => $currentConsentVersion])"
                    />
                @endif

                @if ($this->acceptConsentsAction->isVisible())
                    <x-slot name="footer">
                        {{ $this->acceptConsentsAction }}
                    </x-slot>
                @endif
            </x-asr.card>

            <x-asr.card
                :heading="__('privacy.export.heading')"
                :description="__('privacy.export.description')"
                :icon="Heroicon::OutlinedArrowDownTray"
            >
                <ul role="list" class="grid gap-2 sm:grid-cols-2">
                    @foreach (['account', 'profile', 'interests', 'consents', 'activity', 'notifications', 'excluded'] as $item)
                        <li class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <x-filament::icon
                                :icon="$item === 'excluded' ? Heroicon::EyeSlash : Heroicon::Check"
                                :size="IconSize::Small"
                                @class([
                                    'mt-0.5 shrink-0',
                                    'text-secondary-700 dark:text-secondary-300' => $item !== 'excluded',
                                    'text-gray-500 dark:text-gray-400' => $item === 'excluded',
                                ])
                            />
                            <span>{{ __("privacy.export.includes.{$item}") }}</span>
                        </li>
                    @endforeach
                </ul>

                <x-slot name="footer">
                    {{ $this->downloadDataAction }}

                    <span class="text-xs text-gray-600 dark:text-gray-400">{{ __('privacy.export.format') }}</span>
                </x-slot>
            </x-asr.card>

            <x-asr.card
                tone="danger"
                :heading="__('privacy.delete.heading')"
                :description="__('privacy.delete.description')"
                :icon="Heroicon::OutlinedTrash"
                icon-color="danger"
            >
                <ol role="list" class="flex flex-col gap-2 text-sm text-gray-700 dark:text-gray-300">
                    @foreach (['signed_out', 'hidden', 'erased', 'restore'] as $step)
                        <li class="flex items-start gap-2">
                            <span
                                class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-red-50 text-[0.7rem] font-semibold text-red-700 dark:bg-red-500/15 dark:text-red-300"
                                aria-hidden="true"
                            >{{ $loop->iteration }}</span>
                            <span>{{ __("privacy.delete.steps.{$step}", ['days' => $retentionDays]) }}</span>
                        </li>
                    @endforeach
                </ol>

                @if ($isLastActiveAdministrator)
                    <x-filament::callout
                        color="warning"
                        :icon="Heroicon::OutlinedExclamationTriangle"
                        :heading="__('privacy.delete.last_admin.title')"
                        :description="__('privacy.delete.last_admin.body')"
                        role="alert"
                    />
                @endif

                <x-slot name="footer">
                    {{ $this->deleteAccountAction }}
                </x-slot>
            </x-asr.card>
        </div>

        <aside class="flex min-w-0 flex-col gap-6" aria-label="{{ __('privacy.rights.heading') }}">
            <x-asr.card
                as="div"
                :heading="__('privacy.rights.heading')"
                :description="__('privacy.rights.description')"
                :icon="Heroicon::OutlinedScale"
                icon-color="accent"
            >
                <ul role="list" class="flex flex-col gap-3">
                    @foreach (['access', 'rectification', 'erasure', 'objection'] as $right)
                        <li class="flex flex-col gap-0.5">
                            <span class="text-sm font-semibold text-gray-950 dark:text-white">{{ __("privacy.rights.items.{$right}.title") }}</span>
                            <span class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">{{ __("privacy.rights.items.{$right}.description") }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-asr.card>

            <x-asr.card
                as="div"
                :heading="__('privacy.visibility.heading')"
                :icon="$visibility?->getIcon() ?? Heroicon::OutlinedEye"
                icon-color="gray"
            >
                @if ($visibility !== null)
                    <div class="flex flex-col gap-1">
                        <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $visibility->getLabel() }}</p>
                        <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">{{ $visibility->getDescription() }}</p>
                    </div>
                @else
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('privacy.visibility.no_profile') }}</p>
                @endif

                <x-slot name="footer">
                    <a
                        href="{{ $profileUrl }}"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-primary-700 hover:text-primary-800 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-primary-300 dark:hover:text-primary-200"
                    >
                        {{ __('privacy.visibility.change') }}
                        <x-filament::icon :icon="Heroicon::ArrowRight" :size="IconSize::Small" class="rtl:-scale-x-100" />
                    </a>
                </x-slot>
            </x-asr.card>
        </aside>
    </div>
</x-filament-panels::page>

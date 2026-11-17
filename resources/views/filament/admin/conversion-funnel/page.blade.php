{{--
    App\Filament\Admin\Pages\ConversionFunnel — funnel report of the public site (contract §7.5). Counts only.
--}}
@php
    $number = static fn (?int $value): string => $value === null ? '—' : number_format($value, 0, '.', ' ');
    $percent = static fn (?float $rate): string => $rate === null ? '—' : rtrim(rtrim(number_format($rate, 1, '.', ''), '0'), '.').' %';
    $funnels = [
        'join' => $report['join'],
        'app' => $report['app'],
        'partners' => $report['partners'],
        'newsletter' => $report['newsletter'],
    ];
@endphp

<x-filament-panels::page>
    <div class="flex flex-col gap-6">
        <x-filament::section :heading="__('analytics.funnel.range.heading')" :description="__('analytics.funnel.range.description')">
            <div class="grid gap-4 sm:grid-cols-2 lg:max-w-xl">
                <div class="flex flex-col gap-1.5">
                    <label for="funnel-from" class="text-sm font-medium text-gray-950 dark:text-white">{{ __('analytics.funnel.range.from') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="funnel-from" type="date" wire:model.live="from" dir="ltr" />
                    </x-filament::input.wrapper>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="funnel-until" class="text-sm font-medium text-gray-950 dark:text-white">{{ __('analytics.funnel.range.until') }}</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="funnel-until" type="date" wire:model.live="until" dir="ltr" />
                    </x-filament::input.wrapper>
                </div>
            </div>
        </x-filament::section>

        <div class="grid gap-6 xl:grid-cols-2">
            @foreach ($funnels as $funnel => $steps)
                <x-filament::section :heading="__('analytics.funnel.funnels.'.$funnel.'.heading')" :description="__('analytics.funnel.funnels.'.$funnel.'.description')">
                    <ol class="flex flex-col gap-3" data-funnel="{{ $funnel }}">
                        @foreach ($steps as $step)
                            <li class="flex items-center justify-between gap-4 rounded-xl bg-gray-50 px-4 py-3 dark:bg-white/5" data-step="{{ $step['key'] }}">
                                <span class="text-sm font-medium text-gray-700 dark:text-gray-200">{{ __('analytics.funnel.steps.'.$step['key']) }}</span>
                                <span class="flex items-baseline gap-3 text-end">
                                    <span class="text-lg font-semibold tabular-nums text-gray-950 dark:text-white" dir="ltr">{{ $number($step['value']) }}</span>
                                    @if (! $loop->first)
                                        <span class="text-xs tabular-nums text-gray-500 dark:text-gray-400" dir="ltr" title="{{ __('analytics.funnel.rate_hint') }}">{{ $percent($step['rate']) }}</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ol>

                    @if ($funnel === 'app' && $report['app'][2]['value'] === null)
                        <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">{{ __('analytics.funnel.app_logins_pending') }}</p>
                    @endif
                </x-filament::section>
            @endforeach
        </div>

        <div class="grid gap-6 xl:grid-cols-3">
            <x-filament::section :heading="__('analytics.funnel.contact.heading')">
                <p class="text-3xl font-semibold tabular-nums text-gray-950 dark:text-white" dir="ltr" data-contact-count>{{ $number($report['contact']) }}</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">{{ __('analytics.funnel.contact.description') }}</p>
            </x-filament::section>

            @foreach (['referrers', 'utm_sources'] as $list)
                <x-filament::section :heading="__('analytics.funnel.'.$list.'.heading')">
                    @if ($report[$list] === [])
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('analytics.funnel.empty') }}</p>
                    @else
                        <ul class="flex flex-col divide-y divide-gray-100 dark:divide-white/5">
                            @foreach ($report[$list] as $row)
                                <li class="flex items-center justify-between gap-4 py-2 text-sm">
                                    <span class="truncate text-gray-700 dark:text-gray-200" dir="ltr">{{ $row['label'] }}</span>
                                    <span class="font-semibold tabular-nums text-gray-950 dark:text-white" dir="ltr">{{ $number($row['value']) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-filament::section>
            @endforeach
        </div>

        <x-filament::section :heading="__('analytics.funnel.ab.heading')" :description="__('analytics.funnel.ab.description')">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-gray-600 dark:border-white/10 dark:text-gray-400">
                            <th scope="col" class="py-2 pe-4 text-start font-medium">{{ __('analytics.funnel.ab.variant') }}</th>
                            <th scope="col" class="py-2 pe-4 text-end font-medium">{{ __('analytics.funnel.ab.impressions') }}</th>
                            <th scope="col" class="py-2 pe-4 text-end font-medium">{{ __('analytics.funnel.ab.joins') }}</th>
                            <th scope="col" class="py-2 pe-4 text-end font-medium">{{ __('analytics.funnel.ab.ctr') }}</th>
                            <th scope="col" class="py-2 text-end font-medium">{{ __('analytics.funnel.ab.sign_ups') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($report['ab'] as $variant => $row)
                            <tr class="border-b border-gray-100 last:border-0 dark:border-white/5" data-variant="{{ $variant }}">
                                <th scope="row" class="py-2 pe-4 text-start font-semibold text-gray-950 dark:text-white">{{ __('analytics.settings.variants.'.$variant) }}</th>
                                <td class="py-2 pe-4 text-end tabular-nums" dir="ltr">{{ $number($row['impressions']) }}</td>
                                <td class="py-2 pe-4 text-end tabular-nums" dir="ltr">{{ $number($row['joins']) }}</td>
                                <td class="py-2 pe-4 text-end tabular-nums" dir="ltr">{{ $percent($row['ctr']) }}</td>
                                <td class="py-2 text-end tabular-nums" dir="ltr">{{ $number($row['sign_ups']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        <p class="text-xs text-gray-500 dark:text-gray-400">{{ __('analytics.funnel.privacy_note') }}</p>
    </div>
</x-filament-panels::page>

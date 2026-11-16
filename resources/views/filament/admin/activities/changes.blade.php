{{--
    Old → new comparison of an audit entry (ActivityPresenter::changes()).
    Each value is a list of lines; translated values have one line per language with its own direction.
--}}
@php
    use App\Enums\Locale;

    /** @var list<array{attribute: string, label: string, old: list<array{text: string, locale: ?string, swatch: ?string}>, new: list<array{text: string, locale: ?string, swatch: ?string}>}> $rows */
    $rows = $getState() ?? [];
@endphp

<x-dynamic-component :component="$getEntryWrapperView()" :entry="$entry">
    @if ($rows === [])
        <p class="text-sm text-gray-500 dark:text-gray-400">
            {{ __('admin.activities.changes.none') }}
        </p>
    @else
        <div class="overflow-x-auto rounded-lg ring-1 ring-gray-950/5 dark:ring-white/10">
            <table class="w-full text-start text-sm">
                <caption class="sr-only">{{ __('admin.activities.changes.caption') }}</caption>

                <thead class="bg-gray-50 dark:bg-white/5">
                    <tr>
                        <th scope="col" class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">
                            {{ __('admin.activities.changes.attribute') }}
                        </th>
                        <th scope="col" class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">
                            {{ __('admin.activities.changes.old') }}
                        </th>
                        <th scope="col" class="px-3 py-2 text-start font-semibold text-gray-950 dark:text-white">
                            {{ __('admin.activities.changes.new') }}
                        </th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                    @foreach ($rows as $row)
                        <tr>
                            <th scope="row" class="px-3 py-2 align-top text-start font-medium text-gray-950 dark:text-white">
                                {{ $row['label'] }}
                            </th>

                            @foreach (['old', 'new'] as $side)
                                <td @class([
                                    'px-3 py-2 align-top',
                                    'text-gray-500 dark:text-gray-400' => $side === 'old',
                                    'text-gray-950 dark:text-white' => $side === 'new',
                                ])>
                                    @if ($row[$side] === [])
                                        <span class="sr-only">{{ __('admin.activities.changes.empty_value') }}</span>
                                        <span aria-hidden="true">—</span>
                                    @else
                                        <ul class="flex flex-col gap-1">
                                            @foreach ($row[$side] as $line)
                                                <li class="flex items-start gap-2">
                                                    @if (filled($line['locale']))
                                                        <span class="mt-0.5 shrink-0 rounded bg-gray-100 px-1.5 text-xs font-medium uppercase text-gray-700 dark:bg-white/10 dark:text-gray-200">
                                                            <span class="sr-only">{{ Locale::from($line['locale'])->getLabel() }}:</span>
                                                            <span aria-hidden="true">{{ $line['locale'] }}</span>
                                                        </span>
                                                    @endif

                                                    @if (filled($line['swatch']))
                                                        <span
                                                            class="mt-1 inline-block size-3 shrink-0 rounded-full ring-1 ring-gray-950/10 dark:ring-white/20"
                                                            style="background-color: {{ $line['swatch'] }}"
                                                            aria-hidden="true"
                                                        ></span>
                                                    @endif

                                                    <span
                                                        @if (filled($line['locale']))
                                                            lang="{{ $line['locale'] }}"
                                                            dir="{{ Locale::from($line['locale'])->direction() }}"
                                                        @endif
                                                        class="break-words"
                                                    >{{ $line['text'] }}</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-dynamic-component>

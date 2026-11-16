{{--
    Cause picker (CheckboxList view) of the onboarding wizard and the profile page.
    Each cause is a card in its own colour (SDG colours for the UN goals); the real checkbox stays in the
    card (visually hidden) so keyboards and screen readers work as with a native checkbox list.
    Data: $causeGroups from InteractsWithProfileForm::getCauseCardGroups().
--}}
@php
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;

    $statePath = $getStatePath();
    $fieldId = $getId();
    $maxItems = $getMaxItems();
    $isFieldDisabled = $isDisabled();
    $describedBy = $field->getAccessibilityAttributes()['aria-describedby'] ?? null;
    $selectedCount = count(array_filter((array) ($getState() ?? [])));
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field" label-tag="div">
    <div
        x-data="{
            state: $wire.{{ $applyStateBindingModifiers("\$entangle('{$statePath}')") }},
            max: @js($maxItems),
            get selected() {
                return Array.isArray(this.state) ? this.state : []
            },
            isLocked(value) {
                return this.max !== null && ! this.selected.includes(value) && this.selected.length >= this.max
            },
        }"
        x-init="if (! Array.isArray(state)) { state = [] }"
        role="group"
        aria-labelledby="{{ $fieldId }}-label"
        @if (filled($describedBy)) aria-describedby="{{ $describedBy }}" @endif
        class="flex flex-col gap-6"
    >
        @if ($maxItems)
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm" aria-live="polite">
                <span
                    class="inline-flex items-center gap-1.5 rounded-full bg-primary-50 px-3 py-1 font-medium text-primary-800 ring-1 ring-primary-600/20 dark:bg-primary-400/10 dark:text-primary-200 dark:ring-primary-400/30"
                    x-text="@js(__('profile.fields.causes.counter', ['max' => $maxItems])).replace(':count', selected.length)"
                >{{ __('profile.fields.causes.counter', ['max' => $maxItems, 'count' => $selectedCount]) }}</span>

                <span
                    x-cloak
                    x-show="max !== null && selected.length >= max"
                    class="text-gray-600 dark:text-gray-300"
                >{{ __('profile.fields.causes.max_reached') }}</span>
            </div>
        @endif

        @foreach ($causeGroups as $group)
            <fieldset class="flex min-w-0 flex-col gap-3" wire:key="{{ $statePath }}.groups.{{ $group['key'] }}">
                <legend class="mb-1 text-sm font-semibold text-gray-950 dark:text-white">
                    {{ $group['heading'] }}
                </legend>

                <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                    {{ $group['description'] }}
                </p>

                <ul role="list" class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4">
                    @foreach ($group['causes'] as $cause)
                        <li class="min-w-0" wire:key="{{ $statePath }}.options.{{ $cause['value'] }}">
                            <label
                                class="group relative flex h-full cursor-pointer flex-col gap-3 rounded-card border border-gray-200 bg-white p-3 transition duration-150 hover:border-gray-300 hover:shadow-soft has-checked:border-primary-600 has-checked:bg-primary-50/70 has-checked:ring-2 has-checked:ring-primary-600/20 has-focus-visible:outline-2 has-focus-visible:outline-offset-2 has-focus-visible:outline-primary-600 has-disabled:cursor-not-allowed has-disabled:opacity-55 has-disabled:hover:shadow-none motion-reduce:transition-none sm:p-4 dark:border-white/10 dark:bg-white/5 dark:hover:border-white/20 dark:has-checked:border-primary-400 dark:has-checked:bg-primary-400/10 dark:has-checked:ring-primary-400/20 dark:has-focus-visible:outline-primary-400"
                            >
                                <input
                                    type="checkbox"
                                    value="{{ $cause['value'] }}"
                                    x-model="state"
                                    x-bind:disabled="isLocked(@js($cause['value']))"
                                    @disabled($isFieldDisabled)
                                    class="peer sr-only"
                                />

                                <span class="flex items-start justify-between gap-2">
                                    <span
                                        class="flex size-10 shrink-0 items-center justify-center rounded-xl shadow-sm"
                                        style="background-color: {{ $cause['color'] }}; color: {{ $cause['foreground'] }};"
                                        aria-hidden="true"
                                    >
                                        <x-filament::icon :icon="$cause['icon']" :size="IconSize::Large" />
                                    </span>

                                    <span
                                        class="flex size-6 shrink-0 items-center justify-center rounded-full border border-gray-300 bg-white text-transparent transition group-has-checked:border-primary-600 group-has-checked:bg-primary-600 group-has-checked:text-white motion-reduce:transition-none dark:border-white/25 dark:bg-gray-900 dark:group-has-checked:border-primary-400 dark:group-has-checked:bg-primary-500"
                                        aria-hidden="true"
                                    >
                                        <x-filament::icon :icon="Heroicon::Check" :size="IconSize::Small" />
                                    </span>
                                </span>

                                <span class="flex min-w-0 flex-col gap-1">
                                    @if (filled($cause['badge']))
                                        <span class="text-xs font-medium text-gray-600 dark:text-gray-400">
                                            {{ $cause['badge'] }}
                                        </span>
                                    @endif

                                    <span class="text-sm font-semibold leading-snug text-gray-950 dark:text-white">
                                        {{ $cause['label'] }}
                                    </span>

                                    @if (filled($cause['description']))
                                        <span class="hidden text-xs leading-relaxed text-gray-600 sm:line-clamp-3 dark:text-gray-400">
                                            {{ $cause['description'] }}
                                        </span>
                                    @endif
                                </span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </fieldset>
        @endforeach
    </div>
</x-dynamic-component>

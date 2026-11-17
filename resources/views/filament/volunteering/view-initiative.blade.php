{{--
    App\Filament\Shared\Pages\Volunteering\ViewInitiative (Phases 5-6 contract §8.1): details, causes, slots,
    sessions and the member's hours. Actions (sign up, withdraw, log hours) are in the page header. Owner:
    p6-volunteering.
--}}
@php
    use Filament\Support\Icons\Heroicon;

    $initiative = $this->getInitiative();
    $initiative->loadMissing(['causes', 'supervisor', 'sessions']);
    $slotsLeft = $initiative->slotsLeft();
    $hours = $this->myHours();
@endphp

<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6 lg:col-span-2">
            <x-filament::section :heading="__('volunteering.sections.about')">
                <div class="flex flex-col gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <x-filament::badge :color="$initiative->status->getColor()">{{ $initiative->status->getLabel() }}</x-filament::badge>
                        @foreach ($initiative->causes as $cause)
                            <x-filament::badge color="gray">{{ $cause->name }}</x-filament::badge>
                        @endforeach
                    </div>

                    @if (filled($initiative->description))
                        <div class="prose prose-sm max-w-none break-words dark:prose-invert">{!! $initiative->safeDescription() !!}</div>
                    @endif
                </div>
            </x-filament::section>

            <x-filament::section :heading="__('volunteering.sections.sessions')">
                @if ($initiative->sessions->isEmpty())
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('volunteering.empty_sessions') }}</p>
                @else
                    <ul role="list" class="divide-y divide-gray-950/5 dark:divide-white/10">
                        @foreach ($initiative->sessions as $session)
                            <li wire:key="session-{{ $session->id }}" class="flex flex-col gap-1 py-3">
                                <p class="text-sm font-medium text-gray-950 dark:text-white">
                                    {{ $session->title ?? __('models.initiative_session.singular') }}
                                </p>
                                <p class="text-sm text-gray-600 dark:text-gray-400">
                                    {{ $session->starts_at->isoFormat('LLLL') }} — {{ $session->ends_at->isoFormat('LT') }}
                                    @if (filled($session->location))
                                        · {{ $session->location }}
                                    @endif
                                </p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-filament::section>

            <x-filament::section :heading="__('volunteering.sections.my_hours')">
                @if ($hours->isEmpty())
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('volunteering.empty_hours.description') }}</p>
                @else
                    @include('filament.volunteering.partials.hours-list', ['hours' => $hours, 'withInitiative' => false, 'deletable' => true])
                @endif
            </x-filament::section>
        </div>

        <x-filament::section :heading="__('volunteering.sections.practical')">
            <dl class="flex flex-col gap-3 text-sm">
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">{{ __('volunteering.card.dates') }}</dt>
                    <dd class="text-gray-950 dark:text-white">
                        {{ $initiative->starts_on->isoFormat('LL') }}
                        @if ($initiative->ends_on)
                            — {{ $initiative->ends_on->isoFormat('LL') }}
                        @endif
                    </dd>
                </div>
                @if (filled($initiative->location))
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('models.attributes.location') }}</dt>
                        <dd class="text-gray-950 dark:text-white">{{ $initiative->location }}</dd>
                    </div>
                @endif
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">{{ __('models.attributes.slots') }}</dt>
                    <dd class="text-gray-950 dark:text-white">
                        {{ $slotsLeft === null ? __('volunteering.card.unlimited') : __('volunteering.card.slots_left', ['count' => $slotsLeft]) }}
                    </dd>
                </div>
                @if ($initiative->supervisor)
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">{{ __('models.attributes.supervisor') }}</dt>
                        <dd class="flex items-center gap-2 text-gray-950 dark:text-white">
                            <x-filament::icon :icon="Heroicon::OutlinedUser" class="h-4 w-4 text-gray-400" />
                            {{ $initiative->supervisor->display_name }}
                        </dd>
                    </div>
                @endif
            </dl>
        </x-filament::section>
    </div>
</x-filament-panels::page>

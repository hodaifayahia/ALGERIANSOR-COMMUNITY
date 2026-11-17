{{--
    App\Filament\Shared\Pages\Events\ViewEvent (Phases 5-6 contract §8.1): details and description, the registration
    panel (seats, register / waitlist / cancel, ticket with QR code and code) and, for organisers, attendance counts with
    the check-in, export and edit links. Owner: p6-events.
--}}
@php
    use App\Enums\EventStatus;
    use App\Enums\RegistrationStatus;
    use Filament\Support\Icons\Heroicon;

    $event = $this->getEvent();
    $registration = $this->registration();
    $seatsLeft = $event->seatsLeft();
    $format = __('events.formats.datetime');
    $locale = app()->getLocale();
@endphp

<x-filament-panels::page>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="flex flex-col gap-6 lg:col-span-2">
            @if ($event->status === EventStatus::Cancelled)
                <div role="status" class="rounded-xl bg-danger-50 p-4 text-sm font-medium text-danger-700 ring-1 ring-danger-600/20 dark:bg-danger-400/10 dark:text-danger-300">
                    {{ __('events.view.cancelled_banner') }}
                </div>
            @elseif ($event->status === EventStatus::Draft)
                <div role="status" class="rounded-xl bg-gray-50 p-4 text-sm font-medium text-gray-700 ring-1 ring-gray-600/20 dark:bg-white/5 dark:text-gray-300">
                    {{ __('events.view.draft_banner') }}
                </div>
            @endif

            <x-filament::section :heading="__('events.view.details')" :icon="Heroicon::OutlinedCalendarDays">
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('events.view.when') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-950 dark:text-white">
                            <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->locale($locale)->translatedFormat($format) }}</time>
                            –
                            <time datetime="{{ $event->ends_at->toIso8601String() }}">{{ $event->ends_at->locale($locale)->translatedFormat($format) }}</time>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('models.attributes.event_type') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-950 dark:text-white">{{ $event->type->getLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('models.attributes.event_format') }}</dt>
                        <dd class="mt-1 flex items-center gap-1.5 text-sm font-medium text-gray-950 dark:text-white">
                            <x-filament::icon :icon="$event->format->getIcon()" class="size-4" />
                            {{ $event->format->getLabel() }}
                        </dd>
                    </div>
                    @if ($event->location)
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('models.attributes.location') }}</dt>
                            <dd class="mt-1 text-sm font-medium text-gray-950 dark:text-white">{{ $event->location }}</dd>
                        </div>
                    @endif
                    @if ($event->online_url && ($registration?->status === RegistrationStatus::Registered || $this->canManage()))
                        <div class="sm:col-span-2">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('models.attributes.online_url') }}</dt>
                            <dd class="mt-1 text-sm">
                                <x-filament::link :href="$event->online_url" target="_blank" rel="noopener noreferrer nofollow">{{ $event->online_url }}</x-filament::link>
                            </dd>
                        </div>
                    @endif
                    @if ($event->registration_deadline)
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('models.attributes.registration_deadline') }}</dt>
                            <dd class="mt-1 text-sm font-medium text-gray-950 dark:text-white">{{ $event->registration_deadline->locale($locale)->translatedFormat($format) }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt class="text-sm text-gray-500 dark:text-gray-400">{{ __('models.attributes.organizer') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-950 dark:text-white">{{ $event->organizer?->display_name ?? __('events.common.deleted_member') }}</dd>
                    </div>
                </dl>
            </x-filament::section>

            @if (filled($event->description))
                <x-filament::section :heading="__('models.attributes.description')">
                    <div class="prose prose-sm max-w-none break-words dark:prose-invert">{!! $event->safeDescription() !!}</div>
                </x-filament::section>
            @endif
        </div>

        <div class="flex flex-col gap-6">
            <x-filament::section :heading="__('events.view.registration')" :icon="Heroicon::OutlinedTicket">
                <div class="flex flex-col gap-4">
                    <p class="text-sm text-gray-700 dark:text-gray-300">
                        {{ $seatsLeft === null ? __('events.page.no_capacity') : __('events.page.seats_left', ['count' => $seatsLeft]) }}
                    </p>

                    @if ($registration?->isActive())
                        <p class="flex items-center gap-2 text-sm font-medium">
                            <x-filament::badge :color="$registration->status->getColor()">{{ $registration->status->getLabel() }}</x-filament::badge>
                            @if ($position = $this->waitlistPosition())
                                <span class="text-gray-600 dark:text-gray-400">{{ __('events.view.waitlist_position', ['position' => $position]) }}</span>
                            @endif
                        </p>
                    @elseif ($event->status === EventStatus::Published && ! $event->registrationOpen())
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('events.view.registration_closed') }}</p>
                    @elseif ($event->isFull() && ! $event->waitlist_enabled && $event->status === EventStatus::Published)
                        <p class="text-sm text-gray-600 dark:text-gray-400">{{ __('events.errors.full') }}</p>
                    @endif

                    <div class="flex flex-wrap gap-3">
                        {{ $this->registerAction }}
                        {{ $this->cancelRegistrationAction }}
                    </div>

                    @if ($svg = $this->ticketSvg())
                        <div class="flex flex-col items-center gap-2 rounded-xl bg-white p-4 ring-1 ring-gray-950/10">
                            <p class="text-sm font-semibold text-gray-950">{{ __('events.view.ticket') }}</p>
                            <div class="w-48 max-w-full" role="img" aria-label="{{ __('events.view.ticket_qr') }}">{!! $svg !!}</div>
                            <p class="text-xs text-gray-600">{{ __('models.attributes.ticket_code') }}</p>
                            <code dir="ltr" class="break-all text-center font-mono text-xs text-gray-950 select-all">{{ $registration->ticket_code }}</code>
                            @if ($registration->isCheckedIn())
                                <x-filament::badge color="success">{{ __('events.view.checked_in') }}</x-filament::badge>
                            @endif
                        </div>
                    @endif
                </div>
            </x-filament::section>

            @if ($this->canManage())
                @php($attendance = $this->attendance())
                <x-filament::section :heading="__('events.view.organiser')" :icon="Heroicon::OutlinedUsers">
                    <dl class="grid grid-cols-3 gap-2 text-center">
                        @foreach (['registered', 'waitlisted', 'checked_in'] as $key)
                            <div class="rounded-lg bg-gray-50 p-2 dark:bg-white/5">
                                <dt class="text-xs text-gray-500 dark:text-gray-400">{{ __('events.view.counts.'.$key) }}</dt>
                                <dd class="text-lg font-semibold text-gray-950 dark:text-white">{{ $attendance[$key] }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <div class="mt-4 flex flex-wrap gap-3">
                        @if ($url = $this->checkInUrl())
                            <x-filament::button tag="a" :href="$url" :icon="Heroicon::OutlinedQrCode" size="sm">{{ __('events.actions.check_in_page') }}</x-filament::button>
                        @endif
                        <x-filament::button tag="a" :href="route('events.attendance', $event->uuid)" :icon="Heroicon::OutlinedArrowDownTray" color="gray" size="sm">{{ __('events.actions.export') }}</x-filament::button>
                        @if ($url = $this->manageUrl())
                            <x-filament::button tag="a" :href="$url" :icon="Heroicon::OutlinedPencilSquare" color="gray" size="sm">{{ __('events.actions.edit') }}</x-filament::button>
                        @endif
                    </div>
                </x-filament::section>
            @endif
        </div>
    </div>
</x-filament-panels::page>

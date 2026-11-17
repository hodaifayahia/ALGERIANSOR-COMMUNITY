{{--
    Community partial "space-about" (Phase 4 contract §8.1), included with @include so $this is the SpacePage:
    description, rules, owner, coordinators and club officers. Data: $space, $leaders (active owner, coordinators
    and office holders, with user.media). Owner: p4-spaces.
--}}
@php
    use App\Enums\SpaceRole;

    $owners = $leaders->filter(fn ($row) => $row->role === SpaceRole::Owner);
    $moderators = $leaders->filter(fn ($row) => $row->role === SpaceRole::Moderator);
    $officers = $space->isClub()
        ? $leaders->filter(fn ($row) => $row->club_office !== null)->sortBy(fn ($row) => $row->club_office->order())
        : collect();
@endphp

<div class="grid gap-6 lg:grid-cols-3">
    <div class="flex flex-col gap-6 lg:col-span-2">
        <x-filament::section :heading="__('spaces.about.description')">
            @if (filled($space->description))
                <p class="whitespace-pre-line text-sm leading-relaxed text-gray-700 dark:text-gray-300">{{ $space->description }}</p>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('spaces.about.no_description') }}</p>
            @endif
        </x-filament::section>

        <x-filament::section :heading="__('spaces.about.rules')">
            @if (filled($space->rules))
                <p class="whitespace-pre-line text-sm leading-relaxed text-gray-700 dark:text-gray-300">{{ $space->rules }}</p>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">{{ __('spaces.about.no_rules') }}</p>
            @endif
        </x-filament::section>
    </div>

    <x-filament::section :heading="__('spaces.about.team')">
        <dl class="flex flex-col gap-4 text-sm">
            <div class="flex flex-col gap-1">
                <dt class="font-medium text-gray-500 dark:text-gray-400">{{ __('spaces.about.owner') }}</dt>
                <dd class="text-gray-950 dark:text-white">
                    {{ $owners->map(fn ($row) => $row->user?->display_name)->filter()->join(__('spaces.about.separator')) ?: __('spaces.about.no_owner') }}
                </dd>
            </div>

            <div class="flex flex-col gap-1">
                <dt class="font-medium text-gray-500 dark:text-gray-400">{{ __('spaces.about.moderators') }}</dt>
                <dd class="text-gray-950 dark:text-white">
                    {{ $moderators->map(fn ($row) => $row->user?->display_name)->filter()->join(__('spaces.about.separator')) ?: __('spaces.about.no_moderators') }}
                </dd>
            </div>

            @if ($space->isClub())
                <div class="flex flex-col gap-1">
                    <dt class="font-medium text-gray-500 dark:text-gray-400">{{ __('spaces.about.officers') }}</dt>
                    <dd>
                        @if ($officers->isEmpty())
                            <span class="text-gray-500 dark:text-gray-400">{{ __('spaces.about.no_officers') }}</span>
                        @else
                            <ul role="list" class="flex flex-col gap-1">
                                @foreach ($officers as $row)
                                    <li class="text-gray-950 dark:text-white">
                                        <span class="text-gray-500 dark:text-gray-400">{{ $row->club_office->getLabel() }}:</span>
                                        {{ $row->user?->display_name }}
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </dd>
                </div>
            @endif

            <div class="flex flex-col gap-1">
                <dt class="font-medium text-gray-500 dark:text-gray-400">{{ __('spaces.about.access') }}</dt>
                <dd class="text-gray-700 dark:text-gray-300">{{ $space->access->description() }}</dd>
            </div>

            <div class="flex flex-col gap-1">
                <dt class="font-medium text-gray-500 dark:text-gray-400">{{ __('spaces.about.created') }}</dt>
                <dd class="text-gray-700 dark:text-gray-300">{{ $space->created_at?->translatedFormat('j F Y') }}</dd>
            </div>
        </dl>
    </x-filament::section>
</div>

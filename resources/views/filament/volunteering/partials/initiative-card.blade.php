{{--
    An initiative card of the volunteering page: status, causes, dates, place and slots left, linked to the initiative.
    Expects $initiative (with causes, active_volunteers_count) and $joined.
--}}
@php
    use App\Filament\Shared\Pages\Volunteering\ViewInitiative;
    use Filament\Support\Icons\Heroicon;

    $slotsLeft = $initiative->slotsLeft();
@endphp

<article class="flex h-full flex-col gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
    <div class="flex flex-wrap items-center gap-2">
        <x-filament::badge :color="$initiative->status->getColor()">{{ $initiative->status->getLabel() }}</x-filament::badge>
        @if ($joined)
            <x-filament::badge color="success" :icon="Heroicon::OutlinedCheck">{{ __('volunteering.card.joined') }}</x-filament::badge>
        @endif
    </div>

    <h3 class="text-base font-semibold text-gray-950 dark:text-white">
        <a href="{{ ViewInitiative::getUrl(['initiative' => $initiative->uuid]) }}" class="hover:underline focus-visible:underline">
            {{ $initiative->title }}
        </a>
    </h3>

    @if ($initiative->causes->isNotEmpty())
        <ul class="flex flex-wrap gap-1" aria-label="{{ __('models.attributes.causes') }}">
            @foreach ($initiative->causes as $cause)
                <li><x-filament::badge color="gray" size="sm">{{ $cause->name }}</x-filament::badge></li>
            @endforeach
        </ul>
    @endif

    <dl class="mt-auto flex flex-col gap-1 text-sm text-gray-600 dark:text-gray-400">
        <div class="flex items-center gap-2">
            <dt><x-filament::icon :icon="Heroicon::OutlinedCalendar" class="h-4 w-4" /><span class="sr-only">{{ __('volunteering.card.dates') }}</span></dt>
            <dd>
                {{ $initiative->starts_on->isoFormat('LL') }}
                @if ($initiative->ends_on)
                    — {{ $initiative->ends_on->isoFormat('LL') }}
                @endif
            </dd>
        </div>
        @if (filled($initiative->location))
            <div class="flex items-center gap-2">
                <dt><x-filament::icon :icon="Heroicon::OutlinedMapPin" class="h-4 w-4" /><span class="sr-only">{{ __('models.attributes.location') }}</span></dt>
                <dd>{{ $initiative->location }}</dd>
            </div>
        @endif
        <div class="flex items-center gap-2">
            <dt><x-filament::icon :icon="Heroicon::OutlinedUsers" class="h-4 w-4" /><span class="sr-only">{{ __('models.attributes.slots') }}</span></dt>
            <dd>
                {{ $slotsLeft === null ? __('volunteering.card.unlimited') : __('volunteering.card.slots_left', ['count' => $slotsLeft]) }}
            </dd>
        </div>
    </dl>
</article>

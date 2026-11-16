{{--
    Institution switcher of national administrators (admin panel topbar, render hook global-search.before; contract §7.1).
    Renders nothing for anyone else. "All institutions" first, then every active institution in display order (looked up
    without scopes on purpose: the list must stay complete while a national administrator views one institution), plus
    the institution currently viewed if it has been deactivated meanwhile. Names follow the member's language.

    A plain form posting to route('institution.switch') with an explicit submit button (no change of context on
    selection alone, WCAG 3.2.2); the visible label is the select's accessible name.
--}}
@php
    use App\Models\Institution;
    use App\Models\User;
    use App\Support\Institutions\CurrentInstitution;
    use Filament\Support\Icons\Heroicon;

    $currentInstitution = CurrentInstitution::instance();
    $user = filament()->auth()->user();
@endphp

@if ($currentInstitution->canSwitch($user instanceof User ? $user : null))
    @php
        $currentId = $currentInstitution->isNationalView() ? $currentInstitution->id() : null;

        $institutions = Institution::withoutGlobalScopes()
            ->where(fn ($query) => $query->where('is_active', true)->when($currentId !== null, fn ($query) => $query->orWhereKey($currentId)))
            ->ordered()
            ->get(['id', 'uuid', 'code', 'name', 'short_name', 'is_active', 'sort_order']);

        $selectId = 'asr-institution-switcher-select';
    @endphp

    <form
        method="POST"
        action="{{ route('institution.switch') }}"
        class="asr-institution-switcher flex items-center gap-x-2"
    >
        @csrf

        <label for="{{ $selectId }}" class="sr-only">
            {{ __('institutions.switcher.label') }}
        </label>

        <x-filament::input.wrapper
            :prefix-icon="Heroicon::OutlinedBuildingLibrary"
            class="w-40 sm:w-56"
        >
            <x-filament::input.select
                id="{{ $selectId }}"
                name="institution"
                title="{{ __('institutions.switcher.label') }}"
            >
                <option value="{{ CurrentInstitution::ALL }}" @selected($currentId === null)>
                    {{ __('institutions.switcher.all') }}
                </option>

                @foreach ($institutions as $institution)
                    @php
                        $institutionName = filled($institution->short_name) ? $institution->short_name : $institution->name;
                    @endphp

                    <option
                        value="{{ $institution->uuid }}"
                        @selected($currentId === (int) $institution->getKey())
                    >
                        {{ $institution->is_active ? $institutionName : __('institutions.switcher.inactive', ['name' => $institutionName]) }}
                    </option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>

        <x-filament::icon-button
            type="submit"
            color="gray"
            :icon="Heroicon::OutlinedArrowsRightLeft"
            :label="__('institutions.switcher.apply')"
            :tooltip="__('institutions.switcher.apply')"
        />
    </form>
@endif

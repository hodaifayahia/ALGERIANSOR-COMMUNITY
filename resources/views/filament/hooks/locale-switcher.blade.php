{{--
    Language switcher of the panels, in the user menu right after the profile item
    (render hook panels::user-menu.profile.after). Each language is written in itself and the current one is
    checked. route('locale.switch') saves the choice (session and member preference) and comes back here;
    it is a full page load, so the page direction changes with the language.
--}}
@php
    use App\Enums\Locale;

    $currentLocale = Locale::tryFrom(app()->getLocale()) ?? Locale::default();
@endphp

<div role="group" aria-label="{{ __('branding.locale_switcher.label') }}" class="asr-locale-switcher">
    @foreach (Locale::cases() as $locale)
        <a
            href="{{ route('locale.switch', ['locale' => $locale->value]) }}"
            role="menuitemradio"
            aria-checked="{{ $locale === $currentLocale ? 'true' : 'false' }}"
            tabindex="-1"
            lang="{{ $locale->value }}"
            hreflang="{{ $locale->value }}"
            dir="{{ $locale->direction() }}"
            class="asr-locale-switcher-option"
        >
            {{ $locale->nativeName() }}
        </a>
    @endforeach
</div>

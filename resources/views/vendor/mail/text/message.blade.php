@php
    $siteName = \App\Settings\GeneralSettings::translatedOrDefault('site_name');
@endphp
<x-mail::layout>
    {{-- Header --}}
    <x-slot:header>
        <x-mail::header :url="url('/')">
            {{ $siteName }}
        </x-mail::header>
    </x-slot:header>

    {{-- Body --}}
    {{ $slot }}

    {{-- Subcopy --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {{ $subcopy }}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Footer --}}
    <x-slot:footer>
        <x-mail::footer>
            {{ __('account.mail.footer', ['site' => $siteName]) }}
            © {{ date('Y') }} {{ $siteName }}. {{ __('account.mail.rights') }}
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>

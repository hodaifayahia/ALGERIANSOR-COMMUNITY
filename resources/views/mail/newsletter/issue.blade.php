<x-mail::message>
@if ($isTest)
<x-mail::panel>
{{ __('newsletter.mail.test_notice') }}
</x-mail::panel>

@endif
{{ $body }}

@if ($unsubscribeUrl)
<x-slot:subcopy>
{{ __('newsletter.mail.unsubscribe_line') }} <a href="{{ $unsubscribeUrl }}">{{ __('newsletter.mail.unsubscribe_link') }}</a>
</x-slot:subcopy>
@endif
</x-mail::message>

{{--
    ASR mail layout (published from Laravel, B2): the language and direction follow the locale the mail is
    rendered in (the recipient's preference for notifications), so Arabic mails read right to left.
    The `rtl` / `ltr` class on the body drives the direction rules of themes/default.css.
--}}
@php
    $mailLocale = \App\Enums\Locale::tryFrom(app()->getLocale()) ?? \App\Enums\Locale::default();
    $mailDirection = $mailLocale->direction();
    $mailAlign = $mailDirection === 'rtl' ? 'right' : 'left';
@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ $mailLocale->value }}" dir="{{ $mailDirection }}">
<head>
<title>{{ \App\Settings\GeneralSettings::translatedOrDefault('site_name') }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
@media only screen and (max-width: 600px) {
.inner-body {
width: 100% !important;
}

.footer {
width: 100% !important;
}
}

@media only screen and (max-width: 500px) {
.button {
width: 100% !important;
}
}
</style>
{!! $head ?? '' !!}
</head>
<body class="{{ $mailDirection }}" dir="{{ $mailDirection }}">

<table class="wrapper" width="100%" cellpadding="0" cellspacing="0" role="presentation" dir="{{ $mailDirection }}">
<tr>
<td align="center">
<table class="content" width="100%" cellpadding="0" cellspacing="0" role="presentation">
{!! $header ?? '' !!}

<!-- Email Body -->
<tr>
<td class="body" width="100%" cellpadding="0" cellspacing="0" style="border: hidden !important;">
<table class="inner-body" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation" dir="{{ $mailDirection }}">
<!-- Body content -->
<tr>
<td class="content-cell" dir="{{ $mailDirection }}" align="{{ $mailAlign }}">
{!! Illuminate\Mail\Markdown::parse($slot) !!}

{!! $subcopy ?? '' !!}
</td>
</tr>
</table>
</td>
</tr>

{!! $footer ?? '' !!}
</table>
</td>
</tr>
</table>
</body>
</html>

@props(['url'])
{{--
    ASR mail header (B2): the logo above the site name. The logo is decorative (alt=""), the name is text.
    The logo uploaded in the general settings replaces the bundled one (B1) when every mail client can display it
    (PNG or JPEG). Outlook for Windows cannot display WebP, so a WebP logo keeps the bundled PNG in e-mails.
--}}
@php
    $customLogo = \App\Support\Brand\BrandAssets::customLogoUrl();
    $customLogoExtension = strtolower(pathinfo((string) parse_url((string) $customLogo, PHP_URL_PATH), PATHINFO_EXTENSION));
    $logo = $customLogo !== null && in_array($customLogoExtension, ['png', 'jpg', 'jpeg'], true)
        ? $customLogo
        : asset(\App\Support\Brand\BrandAssets::LOGO_PNG);
@endphp
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
<img src="{{ $logo }}" class="logo" alt="" height="56">
<span class="header-name">{!! $slot !!}</span>
</a>
</td>
</tr>

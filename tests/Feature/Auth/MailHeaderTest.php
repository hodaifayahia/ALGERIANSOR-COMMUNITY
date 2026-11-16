<?php

use App\Settings\GeneralSettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Storage;

/*
 * Header of the HTML e-mails (resources/views/vendor/mail/html/header.blade.php): the platform logo above its name.
 * The logo URL comes from the real public disk configuration, because e-mail clients need its absolute URL.
 */

function mailHtmlWithHeader(): string
{
    return (string) (new MailMessage)->line('Bienvenue sur la plateforme.')->render();
}

it('shows the bundled logo while no logo has been uploaded', function (): void {
    $html = mailHtmlWithHeader();

    expect($html)->toContain('src="'.asset('images/brand/logo.png').'"');
});

it('shows the logo uploaded in the general settings when every mail client can display it', function (string $path): void {
    GeneralSettings::fake(['logo_light_path' => $path]);

    $html = mailHtmlWithHeader();

    expect($html)->toContain('src="'.Storage::disk('public')->url($path).'"')
        ->not->toContain('images/brand/logo.png');
})->with([
    'PNG' => 'brand/logo.png',
    'JPEG' => 'brand/logo.jpg',
]);

it('keeps the bundled PNG logo when the uploaded logo is a WebP image, which Outlook for Windows cannot display', function (): void {
    GeneralSettings::fake(['logo_light_path' => 'brand/logo.webp']);

    $html = mailHtmlWithHeader();

    expect($html)->toContain('src="'.asset('images/brand/logo.png').'"')
        ->not->toContain('brand/logo.webp');
});

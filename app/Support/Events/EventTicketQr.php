<?php

declare(strict_types=1);

namespace App\Support\Events;

use App\Models\EventRegistration;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * The QR code of a ticket (ADR P56-N): an inline SVG of `route('events.check-in', $code)`, through the transitive
 * chillerlan/php-qrcode package behind this single wrapper (swap it here only). Scanning it with a phone opens the
 * check-in redirect, which only the organiser (or an administrator of the event) can follow.
 */
final class EventTicketQr
{
    public function svg(EventRegistration $registration): string
    {
        $options = new QROptions([
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'addQuietzone' => true,
        ]);

        return (string) (new QRCode($options))->render($this->url($registration));
    }

    public function url(EventRegistration $registration): string
    {
        return route('events.check-in', $registration->ticket_code);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Events;

use App\Filament\Shared\Pages\Events\EventCheckIn;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Target of a ticket's QR code (ADR P56-J): the registration by code (unscoped look-up), then its event through the
 * scoped query; 404 unless the member may check in that event, then a redirect to the EventCheckIn page of their
 * panel (teacher or admin) with the code prefilled. Nothing is written here: the organiser confirms on the page.
 */
class TicketCheckInController extends Controller
{
    public function __invoke(Request $request, string $code): RedirectResponse
    {
        $user = $request->user();
        $registration = strlen($code) === 32 ? EventRegistration::query()->where('ticket_code', $code)->first() : null;
        $event = $registration === null ? null : Event::query()->find($registration->event_id);
        $panel = $user instanceof User ? $user->homePanelId() : null;

        abort_unless(
            $user instanceof User && $event !== null && in_array($panel, ['teacher', 'admin'], true) && $user->can('checkIn', $event),
            404,
        );

        return redirect()->to(EventCheckIn::getUrl(['event' => $event->uuid, 'code' => $code], panel: $panel));
    }
}

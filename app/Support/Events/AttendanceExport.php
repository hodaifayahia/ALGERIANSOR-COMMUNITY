<?php

declare(strict_types=1);

namespace App\Support\Events;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Support\Str;
use League\Csv\Bom;
use League\Csv\EscapeFormula;
use League\Csv\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Attendance CSV of an event (Phases 5-6 contract §6): one row per registration (registered first, then waitlisted,
 * then cancelled; by registration date) with the columns name, e-mail, status, registered at and checked in at.
 * UTF-8 with a byte order mark (spreadsheets then read Arabic correctly); cells starting with a formula character are
 * neutralised by league/csv's EscapeFormula. Built in memory and streamed, never written to disk. The caller
 * authorises (`exportAttendance`).
 */
final class AttendanceExport
{
    public function stream(Event $event): StreamedResponse
    {
        $csv = $this->csv($event);

        return response()->streamDownload(
            function () use ($csv): void {
                echo $csv;
            },
            $this->filename($event),
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }

    public function csv(Event $event): string
    {
        $writer = Writer::createFromString();
        $writer->setOutputBOM(Bom::Utf8);
        $writer->addFormatter(new EscapeFormula);
        $writer->insertOne([
            __('events.export.columns.name'),
            __('events.export.columns.email'),
            __('events.export.columns.status'),
            __('events.export.columns.registered_at'),
            __('events.export.columns.checked_in_at'),
        ]);

        EventRegistration::query()
            ->where('event_id', $event->getKey())
            ->with('user')
            ->orderByRaw('case status when ? then 0 when ? then 1 else 2 end', [
                RegistrationStatus::Registered->value,
                RegistrationStatus::Waitlisted->value,
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->each(function (EventRegistration $registration) use ($writer): void {
                $writer->insertOne([
                    (string) ($registration->user->display_name ?? __('events.common.deleted_member')),
                    (string) ($registration->user->email ?? ''),
                    (string) $registration->status->getLabel(),
                    $registration->created_at?->format('Y-m-d H:i') ?? '',
                    $registration->checked_in_at?->format('Y-m-d H:i') ?? '',
                ]);
            });

        return $writer->toString();
    }

    public function filename(Event $event): string
    {
        return 'attendance-'.(Str::slug($event->title) ?: $event->uuid).'-'.now()->format('Y-m-d').'.csv';
    }
}

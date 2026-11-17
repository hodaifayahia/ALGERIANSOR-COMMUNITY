<?php

namespace App\Support\Calendar;

use App\Enums\CalendarEntryKind;
use Carbon\CarbonImmutable;

/**
 * One entry of a member's calendar (CalendarFeed): an event they organise or registered for, or an initiative session.
 */
final readonly class CalendarEntry
{
    public function __construct(
        public CalendarEntryKind $kind,
        public string $title,
        public CarbonImmutable $startsAt,
        public CarbonImmutable $endsAt,
        public ?string $location,
        public ?string $url,
    ) {}
}

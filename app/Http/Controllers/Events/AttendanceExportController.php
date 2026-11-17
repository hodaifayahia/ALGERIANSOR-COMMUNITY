<?php

declare(strict_types=1);

namespace App\Http\Controllers\Events;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Support\Events\AttendanceExport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Attendance CSV of an event (AttendanceExport). The event is found by UUID through the scoped query (another
 * institution's event answers 404); members without `exportAttendance` get 403.
 */
class AttendanceExportController extends Controller
{
    public function __invoke(Request $request, string $event, AttendanceExport $export): Response
    {
        $record = Event::query()->where('uuid', $event)->first();

        abort_if($record === null, 404);
        abort_unless($request->user()?->can('exportAttendance', $record) === true, 403);

        return $export->stream($record);
    }
}

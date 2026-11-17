<?php

namespace App\Filament\Admin\Resources\ContentReports\Pages;

use App\Filament\Admin\Resources\ContentReports\Actions\ContentReportActions;
use App\Filament\Admin\Resources\ContentReports\ContentReportResource;
use Filament\Resources\Pages\ViewRecord;

/**
 * A report with the reported item and all its reports, and the resolution actions (Phase 4 contract §8.3).
 * Owner: p4-moderation.
 */
class ViewContentReport extends ViewRecord
{
    protected static string $resource = ContentReportResource::class;

    protected function getHeaderActions(): array
    {
        return ContentReportActions::all();
    }
}

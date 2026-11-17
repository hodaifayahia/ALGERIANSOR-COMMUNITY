<?php

namespace App\Filament\Admin\Resources\ContentReports\Pages;

use App\Filament\Admin\Resources\ContentReports\ContentReportResource;
use Filament\Resources\Pages\ListRecords;

/**
 * The reports queue, open reports by default (Phase 4 contract §8.3). Owner: p4-moderation.
 */
class ListContentReports extends ListRecords
{
    protected static string $resource = ContentReportResource::class;

    public function getSubheading(): ?string
    {
        return __('moderation.admin.subheading');
    }
}

<?php

namespace App\Filament\Shared\Resources\Announcements\Pages;

use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Filament\Shared\Resources\Announcements\Widgets\AnnouncementReadReport;
use App\Models\Announcement;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * The announcement with its read report (Phases 5-6 contract §8.2): summary in the infolist, the audience with read
 * and acknowledged columns in a footer table (shown to those who may see the report).
 */
class ViewAnnouncement extends ViewRecord
{
    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            AnnouncementResource::deleteAction(DeleteAction::make()),
        ];
    }

    protected function getFooterWidgets(): array
    {
        $record = $this->getRecord();

        return $record instanceof Announcement && (auth()->user()?->can('viewReadReport', $record) ?? false)
            ? [AnnouncementReadReport::class]
            : [];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}

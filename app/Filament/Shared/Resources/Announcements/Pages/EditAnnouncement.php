<?php

namespace App\Filament\Shared\Resources\Announcements\Pages;

use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Models\Announcement;
use App\Models\User;
use App\Support\Announcements\AnnouncementService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Edits the announcement through AnnouncementService::update() (audience locked once sent); deletion goes through
 * AnnouncementService::delete().
 */
class EditAnnouncement extends EditRecord
{
    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            AnnouncementResource::deleteAction(DeleteAction::make()),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $user = Filament::auth()->user();
        abort_unless($user instanceof User && $record instanceof Announcement, 403);

        return AnnouncementResource::withFormErrors(fn (): Model => app(AnnouncementService::class)->update($user, $record, $data));
    }
}

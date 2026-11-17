<?php

namespace App\Filament\Shared\Resources\Announcements\Pages;

use App\Filament\Shared\Resources\Announcements\AnnouncementResource;
use App\Models\User;
use App\Support\Announcements\AnnouncementService;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Creates the announcement through AnnouncementService::create() (institution, teacher audience and validation are
 * decided there); Filament saves the attachments afterwards. It is sent by the scheduled dispatch.
 */
class CreateAnnouncement extends CreateRecord
{
    protected static string $resource = AnnouncementResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $user = Filament::auth()->user();
        abort_unless($user instanceof User, 403);

        return AnnouncementResource::withFormErrors(fn (): Model => app(AnnouncementService::class)->create($user, $data));
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}

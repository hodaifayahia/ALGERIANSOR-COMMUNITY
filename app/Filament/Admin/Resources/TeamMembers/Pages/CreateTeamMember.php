<?php

namespace App\Filament\Admin\Resources\TeamMembers\Pages;

use App\Filament\Admin\Resources\TeamMembers\TeamMemberResource;
use App\Models\TeamMember;
use Filament\Resources\Pages\CreateRecord;

class CreateTeamMember extends CreateRecord
{
    protected static string $resource = TeamMemberResource::class;

    /**
     * A photo is kept only with recorded photo consent.
     */
    protected function afterCreate(): void
    {
        $record = $this->getRecord();

        if ($record instanceof TeamMember) {
            EditTeamMember::dropPhotoWithoutConsent($record);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}

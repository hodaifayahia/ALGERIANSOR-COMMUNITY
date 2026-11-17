<?php

namespace App\Filament\Admin\Resources\TeamMembers\Pages;

use App\Filament\Admin\Resources\TeamMembers\Actions\WithdrawTeamMemberConsentAction;
use App\Filament\Admin\Resources\TeamMembers\TeamMemberResource;
use App\Models\TeamMember;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditTeamMember extends EditRecord
{
    protected static string $resource = TeamMemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            WithdrawTeamMemberConsentAction::make()
                ->after(function (): void {
                    $this->getRecord()->refresh();
                    $this->fillForm();
                }),
            DeleteAction::make(),
        ];
    }

    /**
     * A photo is kept only with recorded photo consent: clearing the consent date deletes the photo.
     */
    protected function afterSave(): void
    {
        $record = $this->getRecord();

        if ($record instanceof TeamMember) {
            self::dropPhotoWithoutConsent($record);
        }
    }

    public static function dropPhotoWithoutConsent(TeamMember $member): void
    {
        if ($member->photo_consent_at === null && $member->hasMedia(TeamMember::PHOTO_COLLECTION)) {
            $member->clearMediaCollection(TeamMember::PHOTO_COLLECTION);
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}

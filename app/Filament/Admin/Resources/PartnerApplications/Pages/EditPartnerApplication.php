<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Pages;

use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Typo fixes on a pending application. PartnerApplicationPolicy::update refuses decided applications, so the page
 * is not reachable (403) once the application is approved or rejected.
 */
class EditPartnerApplication extends EditRecord
{
    protected static string $resource = PartnerApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}

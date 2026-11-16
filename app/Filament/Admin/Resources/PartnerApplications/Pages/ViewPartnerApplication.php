<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Pages;

use App\Filament\Admin\Resources\PartnerApplications\Actions\PartnerApplicationActions;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewPartnerApplication extends ViewRecord
{
    protected static string $resource = PartnerApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PartnerApplicationActions::approve(),
            PartnerApplicationActions::reject(),
            PartnerApplicationActions::resendInvitation(),
            EditAction::make(),
            ActionGroup::make([
                DeleteAction::make(),
                RestoreAction::make(),
                ForceDeleteAction::make(),
            ]),
        ];
    }
}

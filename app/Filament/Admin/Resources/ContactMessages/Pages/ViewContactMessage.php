<?php

namespace App\Filament\Admin\Resources\ContactMessages\Pages;

use App\Filament\Admin\Resources\ContactMessages\Actions\ContactMessageActions;
use App\Filament\Admin\Resources\ContactMessages\ContactMessageResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ContactMessageActions::reply(),
            ContactMessageActions::assignToMe(),
            ContactMessageActions::note(),
            ActionGroup::make([
                ...ContactMessageActions::statuses(),
                DeleteAction::make(),
                RestoreAction::make(),
                ContactMessageActions::forceDelete(),
            ]),
        ];
    }
}

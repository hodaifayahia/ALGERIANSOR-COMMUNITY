<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\Actions\GraduateAction;
use App\Filament\Admin\Resources\Users\Actions\RevertGraduationAction;
use App\Filament\Admin\Resources\Users\Actions\UserActions;
use App\Filament\Admin\Resources\Users\UserResource;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Member page: profile infolist, account decisions in the header and the member's activity below.
 */
class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            UserActions::approve(),
            UserActions::reject(),
            EditAction::make(),
            ActionGroup::make([
                UserActions::suspend(),
                UserActions::reactivate(),
                UserActions::impersonate(),
                UserActions::sendPasswordResetLink(),
                GraduateAction::make(),
                RevertGraduationAction::make(),
                DeleteAction::make(),
                RestoreAction::make(),
                UserActions::forceDelete(),
            ])
                ->label(__('admin.common.more_actions'))
                ->icon(Heroicon::EllipsisVertical)
                ->color('gray')
                ->button(),
        ];
    }
}

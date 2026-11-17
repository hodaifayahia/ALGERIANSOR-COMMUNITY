<?php

namespace App\Filament\Admin\Resources\Badges\Pages;

use App\Filament\Admin\Resources\Badges\BadgeResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

/**
 * BadgeResource page `edit` (Phase 8 contract §8.2): the badge form, then its holders (HoldersRelationManager).
 */
class EditBadge extends EditRecord
{
    protected static string $resource = BadgeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}

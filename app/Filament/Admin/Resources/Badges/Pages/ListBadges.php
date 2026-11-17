<?php

namespace App\Filament\Admin\Resources\Badges\Pages;

use App\Filament\Admin\Resources\Badges\BadgeResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * BadgeResource page `index` (Phase 8 contract §8.2).
 */
class ListBadges extends ListRecords
{
    protected static string $resource = BadgeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

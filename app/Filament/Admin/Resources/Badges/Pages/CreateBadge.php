<?php

namespace App\Filament\Admin\Resources\Badges\Pages;

use App\Filament\Admin\Resources\Badges\BadgeResource;
use Filament\Resources\Pages\CreateRecord;

/**
 * BadgeResource page `create` (Phase 8 contract §8.2).
 */
class CreateBadge extends CreateRecord
{
    protected static string $resource = BadgeResource::class;
}

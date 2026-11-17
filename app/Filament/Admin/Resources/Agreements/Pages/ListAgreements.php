<?php

namespace App\Filament\Admin\Resources\Agreements\Pages;

use App\Filament\Admin\Resources\Agreements\AgreementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * AgreementResource page `index` (Phase 8 contract §8.2). Stub of p8-core (owner p8-partners).
 */
class ListAgreements extends ListRecords
{
    protected static string $resource = AgreementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

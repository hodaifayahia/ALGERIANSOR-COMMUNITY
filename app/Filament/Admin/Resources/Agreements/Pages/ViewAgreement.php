<?php

namespace App\Filament\Admin\Resources\Agreements\Pages;

use App\Filament\Admin\Resources\Agreements\AgreementResource;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\ViewRecord;

/**
 * An agreement of the registry (Phase 8 contract §8.2), with its signed PDF and the "set as ASR agreement" action.
 */
class ViewAgreement extends ViewRecord
{
    protected static string $resource = AgreementResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AgreementResource::markPrimaryAction(),
            EditAction::make(),
            RestoreAction::make(),
        ];
    }
}

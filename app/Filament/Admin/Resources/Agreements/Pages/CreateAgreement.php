<?php

namespace App\Filament\Admin\Resources\Agreements\Pages;

use App\Filament\Admin\Resources\Agreements\AgreementResource;
use App\Filament\Admin\Resources\Agreements\Schemas\AgreementForm;
use Filament\Resources\Pages\CreateRecord;

/**
 * Creates a registry agreement (Phase 8 contract §8.2), recording its author.
 */
class CreateAgreement extends CreateRecord
{
    protected static string $resource = AgreementResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = AgreementForm::normalize($data);
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}

<?php

namespace App\Filament\Admin\Resources\Organizations\Pages;

use App\Filament\Admin\Resources\Organizations\OrganizationResource;
use App\Filament\Admin\Resources\Organizations\Schemas\OrganizationForm;
use Filament\Resources\Pages\CreateRecord;

/**
 * An organisation created by hand (for instance a partnership agreed outside the public form). It has no partner
 * account until an application is approved for it; partners are national, so nothing ties it to an institution.
 */
class CreateOrganization extends CreateRecord
{
    protected static string $resource = OrganizationResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['social_links'] = OrganizationForm::normalizeSocialLinks($data['social_links'] ?? null);

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}

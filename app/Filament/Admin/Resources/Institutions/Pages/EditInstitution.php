<?php

namespace App\Filament\Admin\Resources\Institutions\Pages;

use App\Filament\Admin\Resources\Institutions\InstitutionResource;
use App\Filament\Admin\Resources\Institutions\Schemas\InstitutionForm;
use App\Filament\Admin\Resources\Institutions\Tables\InstitutionsTable;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Arr;

class EditInstitution extends EditRecord
{
    protected static string $resource = InstitutionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            InstitutionsTable::deleteAction(),
        ];
    }

    /**
     * Institution administrators never change the national-only settings (contract §5.3), even through forged
     * Livewire state: the fields are disabled in the form and their keys are dropped here.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (! InstitutionResource::actorIsNational()) {
            return Arr::except($data, InstitutionForm::NATIONAL_ONLY_FIELDS);
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}

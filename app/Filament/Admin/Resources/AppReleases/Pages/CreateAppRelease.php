<?php

namespace App\Filament\Admin\Resources\AppReleases\Pages;

use App\Enums\AppReleaseStatus;
use App\Filament\Admin\Resources\AppReleases\AppReleaseResource;
use App\Filament\Admin\Resources\AppReleases\Support\ApkArchive;
use App\Filament\Admin\Resources\PublicPages\Schemas\PublicPageForm;
use App\Models\AppRelease;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

/**
 * A new release starts as a draft; the size and SHA-256 of its APK are computed once the file is stored.
 */
class CreateAppRelease extends CreateRecord
{
    protected static string $resource = AppReleaseResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['changelog'] = PublicPageForm::translations($data['changelog'] ?? null);
        $data['status'] = AppReleaseStatus::Draft;
        $data['created_by'] = Auth::id();

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var AppRelease $release */
        $release = $this->getRecord();

        ApkArchive::syncFileFacts($release->refresh());
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}

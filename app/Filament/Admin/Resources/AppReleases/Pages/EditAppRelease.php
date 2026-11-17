<?php

namespace App\Filament\Admin\Resources\AppReleases\Pages;

use App\Filament\Admin\Resources\AppReleases\AppReleaseResource;
use App\Filament\Admin\Resources\AppReleases\Support\ApkArchive;
use App\Filament\Admin\Resources\PublicPages\Schemas\PublicPageForm;
use App\Models\AppRelease;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Edits a release; Publish / Withdraw / Delete (drafts only) in the header. The size and SHA-256 follow the stored APK.
 */
class EditAppRelease extends EditRecord
{
    protected static string $resource = AppReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AppReleaseResource::publishAction(),
            AppReleaseResource::withdrawAction(),
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['changelog'] = PublicPageForm::translations($data['changelog'] ?? null);

        unset($data['status'], $data['published_at'], $data['download_count'], $data['size_bytes'], $data['sha256']);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var AppRelease $release */
        $release = $this->getRecord();

        ApkArchive::syncFileFacts($release->refresh());
        $this->refreshFormData(['size_bytes', 'sha256']);
    }
}

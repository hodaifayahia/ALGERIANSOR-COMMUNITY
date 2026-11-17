<?php

namespace App\Filament\Admin\Resources\AppReleases\Pages;

use App\Filament\Admin\Resources\AppReleases\AppReleaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAppReleases extends ListRecords
{
    protected static string $resource = AppReleaseResource::class;

    public function getSubheading(): string
    {
        return __('pages.app_releases.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

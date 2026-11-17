<?php

namespace App\Filament\Admin\Resources\SiteImages\Pages;

use App\Filament\Admin\Resources\SiteImages\SiteImageResource;
use Filament\Resources\Pages\ListRecords;

class ListSiteImages extends ListRecords
{
    protected static string $resource = SiteImageResource::class;

    public function getSubheading(): ?string
    {
        return __('site-content.site_images.subheading');
    }
}

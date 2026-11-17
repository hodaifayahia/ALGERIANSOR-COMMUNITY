<?php

namespace App\Filament\Admin\Resources\PublicPages\Pages;

use App\Filament\Admin\Resources\PublicPages\PublicPageResource;
use Filament\Resources\Pages\ListRecords;

/**
 * The public pages (one per PublicPageKey, seeded): no create action, pages are never added or removed here.
 */
class ListPublicPages extends ListRecords
{
    protected static string $resource = PublicPageResource::class;

    public function getSubheading(): string
    {
        return __('pages.resource.subheading');
    }
}

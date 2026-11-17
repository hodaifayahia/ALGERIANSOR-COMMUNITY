<?php

namespace App\Filament\Admin\Resources\ContactMessages\Pages;

use App\Filament\Admin\Resources\ContactMessages\ContactMessageResource;
use Filament\Resources\Pages\ListRecords;

/**
 * The contact inbox. Messages come from the public form only, so there is no create button.
 */
class ListContactMessages extends ListRecords
{
    protected static string $resource = ContactMessageResource::class;
}

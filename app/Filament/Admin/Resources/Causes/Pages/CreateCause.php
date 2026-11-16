<?php

namespace App\Filament\Admin\Resources\Causes\Pages;

use App\Filament\Admin\Resources\Causes\CauseResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCause extends CreateRecord
{
    protected static string $resource = CauseResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}

<?php

namespace App\Filament\Admin\Resources\FaqItems\Pages;

use App\Filament\Admin\Resources\FaqItems\FaqItemResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFaqItem extends CreateRecord
{
    protected static string $resource = FaqItemResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}

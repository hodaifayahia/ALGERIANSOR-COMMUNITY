<?php

namespace App\Filament\Admin\Resources\MediaMentions\Pages;

use App\Filament\Admin\Resources\MediaMentions\MediaMentionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateMediaMention extends CreateRecord
{
    protected static string $resource = MediaMentionResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}

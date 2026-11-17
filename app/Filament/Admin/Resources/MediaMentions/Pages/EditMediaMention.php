<?php

namespace App\Filament\Admin\Resources\MediaMentions\Pages;

use App\Filament\Admin\Resources\MediaMentions\MediaMentionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMediaMention extends EditRecord
{
    protected static string $resource = MediaMentionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}

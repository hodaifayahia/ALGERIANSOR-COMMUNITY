<?php

namespace App\Filament\Admin\Resources\MediaMentions\Pages;

use App\Filament\Admin\Resources\MediaMentions\MediaMentionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMediaMentions extends ListRecords
{
    protected static string $resource = MediaMentionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

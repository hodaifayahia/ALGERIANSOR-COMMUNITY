<?php

namespace App\Filament\Admin\Resources\FaqItems\Pages;

use App\Filament\Admin\Resources\FaqItems\FaqItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListFaqItems extends ListRecords
{
    protected static string $resource = FaqItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

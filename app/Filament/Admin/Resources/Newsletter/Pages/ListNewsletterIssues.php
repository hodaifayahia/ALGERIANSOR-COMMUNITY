<?php

namespace App\Filament\Admin\Resources\Newsletter\Pages;

use App\Filament\Admin\Resources\Newsletter\NewsletterIssueResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * NewsletterIssueResource page `index` (Phase 8 contract §8.2).
 */
class ListNewsletterIssues extends ListRecords
{
    protected static string $resource = NewsletterIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

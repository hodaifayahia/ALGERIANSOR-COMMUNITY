<?php

namespace App\Filament\Admin\Resources\Certificates\Pages;

use App\Filament\Admin\Resources\Certificates\CertificateResource;
use Filament\Resources\Pages\ListRecords;

/**
 * CertificateResource page `index` (Phase 8 contract §8.2): the certificates of the institution with the issuance
 * header actions (event, initiative, project, manual).
 */
class ListCertificates extends ListRecords
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return CertificateResource::issueActions();
    }
}

<?php

namespace App\Filament\Admin\Resources\Certificates\Pages;

use App\Filament\Admin\Resources\Certificates\CertificateResource;
use App\Models\Certificate;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * CertificateResource page `view` (Phase 8 contract §8.2): details, QR preview, print and verify links, revocation.
 */
class ViewCertificate extends ViewRecord
{
    protected static string $resource = CertificateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print')
                ->label(__('certificates.admin.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->url(fn (Certificate $record): string => $record->printUrl(), shouldOpenInNewTab: true),
            Action::make('verify')
                ->label(__('certificates.admin.actions.verify'))
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->url(fn (Certificate $record): string => $record->verifyUrl(), shouldOpenInNewTab: true),
            CertificateResource::revokeAction(),
        ];
    }
}

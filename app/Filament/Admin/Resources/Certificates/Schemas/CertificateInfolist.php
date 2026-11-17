<?php

namespace App\Filament\Admin\Resources\Certificates\Schemas;

use App\Enums\CertificateStatus;
use App\Models\Certificate;
use App\Support\PublicSite\AppQrCode;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * The certificate infolist (Phase 8 contract §8.2, ADR P8-K): code, holder, title, type, hours, issue and revocation
 * details, and the verification QR code (AppQrCode, rendered locally) with its URL.
 */
class CertificateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('certificates.admin.sections.details'))
                    ->icon(Heroicon::OutlinedDocumentCheck)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('code')
                            ->label(__('models.attributes.certificate_code'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('status')
                            ->label(__('models.attributes.certificate_status'))
                            ->state(fn (Certificate $record): CertificateStatus => $record->status())
                            ->badge(),
                        TextEntry::make('holder_name')
                            ->label(__('certificates.admin.columns.holder')),
                        TextEntry::make('type')
                            ->label(__('models.attributes.certificate_type'))
                            ->badge(),
                        TextEntry::make('title')
                            ->label(__('models.attributes.title'))
                            ->columnSpanFull(),
                        TextEntry::make('hours')
                            ->label(__('certificates.admin.columns.hours'))
                            ->numeric(2)
                            ->placeholder('—'),
                        TextEntry::make('issued_at')
                            ->label(__('certificates.admin.columns.issued_at'))
                            ->dateTime(),
                        TextEntry::make('issuer.display_name')
                            ->label(__('certificates.admin.columns.issued_by'))
                            ->placeholder('—'),
                        TextEntry::make('institution.name')
                            ->label(__('models.attributes.institution'))
                            ->placeholder('—'),
                        TextEntry::make('revoked_at')
                            ->label(__('certificates.admin.columns.revoked_at'))
                            ->dateTime()
                            ->visible(fn (Certificate $record): bool => $record->isRevoked()),
                        TextEntry::make('revocation_reason')
                            ->label(__('certificates.admin.fields.reason'))
                            ->visible(fn (Certificate $record): bool => $record->isRevoked()),
                    ]),
                Section::make(__('certificates.admin.sections.verification'))
                    ->icon(Heroicon::OutlinedQrCode)
                    ->schema([
                        TextEntry::make('qr')
                            ->hiddenLabel()
                            ->state(fn (Certificate $record): HtmlString => new HtmlString(
                                '<div class="mx-auto w-40" data-certificate-qr>'.AppQrCode::svg($record->verifyUrl(), 160).'</div>',
                            )),
                        TextEntry::make('verify_url')
                            ->label(__('certificates.admin.columns.verify_url'))
                            ->state(fn (Certificate $record): string => $record->verifyUrl())
                            ->url(fn (Certificate $record): string => $record->verifyUrl(), shouldOpenInNewTab: true)
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr']),
                    ]),
            ]);
    }
}

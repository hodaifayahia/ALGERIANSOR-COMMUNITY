<?php

namespace App\Filament\Admin\Resources\Certificates\Tables;

use App\Enums\CertificateStatus;
use App\Enums\CertificateType;
use App\Filament\Admin\Resources\Certificates\CertificateResource;
use App\Filament\Admin\Resources\Support\InstitutionFields;
use App\Models\Certificate;
use Filament\Actions\ViewAction;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The certificate table (Phase 8 contract §8.2, ADR P8-K): code, holder, title, type, issue date and status; filters
 * type, status and institution; view and revoke per record.
 */
class CertificatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('institution'))
            ->defaultSort('issued_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('models.attributes.certificate_code'))
                    ->searchable()
                    ->copyable()
                    ->fontFamily(FontFamily::Mono),
                TextColumn::make('holder_name')
                    ->label(__('certificates.admin.columns.holder'))
                    ->searchable()
                    ->weight(FontWeight::Medium),
                TextColumn::make('title')
                    ->label(__('models.attributes.title'))
                    ->wrap()
                    ->limit(80),
                TextColumn::make('type')
                    ->label(__('models.attributes.certificate_type'))
                    ->badge()
                    ->toggleable(),
                TextColumn::make('issued_at')
                    ->label(__('certificates.admin.columns.issued_at'))
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('models.attributes.certificate_status'))
                    ->state(fn (Certificate $record): CertificateStatus => $record->status())
                    ->badge(),
                InstitutionFields::column(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('models.attributes.certificate_type'))
                    ->options(CertificateType::class),
                SelectFilter::make('status')
                    ->label(__('models.attributes.certificate_status'))
                    ->options([
                        CertificateStatus::Valid->value => CertificateStatus::Valid->getLabel(),
                        CertificateStatus::Revoked->value => CertificateStatus::Revoked->getLabel(),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        CertificateStatus::Valid->value => $query->whereNull('revoked_at'),
                        CertificateStatus::Revoked->value => $query->whereNotNull('revoked_at'),
                        default => $query,
                    }),
                InstitutionFields::filter(),
            ])
            ->recordActions([
                ViewAction::make(),
                CertificateResource::revokeAction(),
            ]);
    }
}

<?php

namespace App\Filament\Admin\Resources\PartnerApplications\Pages;

use App\Enums\PartnerApplicationStatus;
use App\Filament\Admin\Resources\PartnerApplications\PartnerApplicationResource;
use App\Models\PartnerApplication;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Applications by status, pending first (the tab that opens by default). Applications come from the public form
 * only, so there is no create button.
 */
class ListPartnerApplications extends ListRecords
{
    protected static string $resource = PartnerApplicationResource::class;

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'pending' => Tab::make(__('partners.applications.tabs.pending'))
                ->icon(Heroicon::OutlinedClock)
                ->badge(fn (): ?int => ($count = PartnerApplication::query()->pending()->count()) > 0 ? $count : null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => static::whereStatus($query, PartnerApplicationStatus::Pending))
                ->excludeQueryWhenResolvingRecord(),
            'approved' => Tab::make(__('partners.applications.tabs.approved'))
                ->icon(Heroicon::OutlinedCheckCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => static::whereStatus($query, PartnerApplicationStatus::Approved))
                ->excludeQueryWhenResolvingRecord(),
            'rejected' => Tab::make(__('partners.applications.tabs.rejected'))
                ->icon(Heroicon::OutlinedXCircle)
                ->modifyQueryUsing(fn (Builder $query): Builder => static::whereStatus($query, PartnerApplicationStatus::Rejected))
                ->excludeQueryWhenResolvingRecord(),
            'all' => Tab::make(__('partners.applications.tabs.all')),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'pending';
    }

    /**
     * @param  Builder<PartnerApplication>  $query
     * @return Builder<PartnerApplication>
     */
    protected static function whereStatus(Builder $query, PartnerApplicationStatus $status): Builder
    {
        return $query->where($query->qualifyColumn('status'), $status->value);
    }
}

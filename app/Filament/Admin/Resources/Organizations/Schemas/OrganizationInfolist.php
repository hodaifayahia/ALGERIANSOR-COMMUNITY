<?php

namespace App\Filament\Admin\Resources\Organizations\Schemas;

use App\Filament\Admin\Resources\Support\Translations;
use App\Models\Organization;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OrganizationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('partners.organizations.sections.classification'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        ImageEntry::make('logo')
                            ->label(__('models.attributes.logo'))
                            ->state(fn (Organization $record): ?string => $record->logoUrl())
                            ->imageHeight(80)
                            ->placeholder(__('partners.common.no_logo')),
                        TextEntry::make('type')
                            ->label(__('models.attributes.type'))
                            ->badge(),
                        TextEntry::make('tier')
                            ->label(__('models.attributes.tier'))
                            ->badge()
                            ->placeholder(__('partners.organizations.fields.no_tier')),
                        TextEntry::make('partnership_started_at')
                            ->label(__('models.attributes.partnership_started_at'))
                            ->isoDate('LL')
                            ->placeholder(__('partners.common.not_set')),
                        IconEntry::make('is_active')
                            ->label(__('models.attributes.is_active'))
                            ->boolean(),
                        IconEntry::make('is_public')
                            ->label(__('models.attributes.is_public'))
                            ->boolean(),
                        TextEntry::make('sort_order')
                            ->label(__('models.attributes.sort_order')),
                        TextEntry::make('slug')
                            ->label(__('models.attributes.slug'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('updated_at')
                            ->label(__('models.attributes.updated_at'))
                            ->since()
                            ->isoDateTimeTooltip(),
                    ]),
                Section::make(__('partners.organizations.sections.translations'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 3])
                    ->schema([
                        ...Translations::entries('name', __('partners.organizations.fields.name')),
                        ...Translations::entries('short_name', __('models.attributes.short_name')),
                        ...Translations::entries('description', __('models.attributes.description')),
                    ]),
                Section::make(__('partners.organizations.sections.contact'))
                    ->icon(Heroicon::OutlinedAtSymbol)
                    ->columnSpan(['lg' => 3])
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 4])
                    ->schema([
                        TextEntry::make('website')
                            ->label(__('models.attributes.website'))
                            ->url(fn (Organization $record): ?string => $record->website, shouldOpenInNewTab: true)
                            ->placeholder(__('partners.common.not_set'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('email')
                            ->label(__('partners.organizations.fields.email'))
                            ->copyable()
                            ->placeholder(__('partners.common.not_set'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('phone')
                            ->label(__('models.attributes.phone'))
                            ->placeholder(__('partners.common.not_set'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('city')
                            ->label(__('models.attributes.city'))
                            ->placeholder(__('partners.common.not_set')),
                        TextEntry::make('social_links')
                            ->label(__('models.attributes.social_links'))
                            ->state(fn (Organization $record): array => static::socialLinkLabels($record))
                            ->badge()
                            ->color('gray')
                            ->placeholder(__('partners.common.not_set'))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    /**
     * "Facebook: https://…" for each filled network.
     *
     * @return list<string>
     */
    public static function socialLinkLabels(Organization $record): array
    {
        $labels = [];

        foreach (Organization::SOCIAL_NETWORKS as $network) {
            $url = $record->social_links[$network] ?? null;

            if (is_string($url) && $url !== '') {
                $labels[] = __("partners.organizations.social.{$network}").': '.$url;
            }
        }

        return $labels;
    }
}

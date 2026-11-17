<?php

namespace App\Filament\Admin\Resources\NewsletterSubscribers\Schemas;

use App\Models\NewsletterSubscriber;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * A newsletter address: the subscription (status, language, placement, account) and the double opt-in record
 * (consent version and date, confirmation e-mail, confirmation).
 */
class NewsletterSubscriberInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 2])
            ->components([
                Section::make(__('engagement.admin.newsletter_subscribers.sections.subscription'))
                    ->icon(Heroicon::OutlinedNewspaper)
                    ->schema([
                        TextEntry::make('email')
                            ->label(__('models.attributes.email'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('status')
                            ->label(__('engagement.admin.common.status'))
                            ->badge(),
                        TextEntry::make('locale')
                            ->label(__('engagement.admin.newsletter_subscribers.fields.locale'))
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('source')
                            ->label(__('models.attributes.source'))
                            ->placeholder(__('engagement.admin.common.not_set')),
                        TextEntry::make('account')
                            ->label(__('engagement.admin.newsletter_subscribers.fields.account'))
                            ->state(fn (NewsletterSubscriber $record): ?string => $record->user?->display_name)
                            ->placeholder(__('engagement.admin.common.not_set')),
                    ]),
                Section::make(__('engagement.admin.newsletter_subscribers.sections.consent'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->schema([
                        TextEntry::make('consented_at')
                            ->label(__('models.attributes.consented_at'))
                            ->isoDateTime('LLL'),
                        TextEntry::make('consent_version')
                            ->label(__('models.attributes.consent_version'))
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('confirmation_sent_at')
                            ->label(__('models.attributes.confirmation_sent_at'))
                            ->isoDateTime('LLL')
                            ->placeholder(__('engagement.admin.common.not_set')),
                        TextEntry::make('confirmed_at')
                            ->label(__('models.attributes.confirmed_at'))
                            ->isoDateTime('LLL')
                            ->placeholder(__('engagement.admin.common.not_set')),
                    ]),
            ]);
    }
}

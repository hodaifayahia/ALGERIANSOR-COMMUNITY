<?php

namespace App\Filament\Admin\Resources\NewsletterSubscribers\Pages;

use App\Filament\Admin\Resources\NewsletterSubscribers\NewsletterSubscriberResource;
use App\Filament\Admin\Resources\NewsletterSubscribers\Support\ConfirmedSubscribersExport;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Newsletter subscribers, with the CSV export of the confirmed addresses (`Export:NewsletterSubscriber`). Addresses
 * come from the public double opt-in only, so there is no create button.
 */
class ListNewsletterSubscribers extends ListRecords
{
    protected static string $resource = NewsletterSubscriberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportConfirmed')
                ->label(__('engagement.admin.newsletter_subscribers.export.label'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->authorize(fn (): bool => self::actor()?->can('export', NewsletterSubscriber::class) ?? false)
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedArrowDownTray)
                ->modalHeading(__('engagement.admin.newsletter_subscribers.export.modal_heading'))
                ->modalDescription(__('engagement.admin.newsletter_subscribers.export.modal_description'))
                ->modalSubmitActionLabel(__('engagement.admin.newsletter_subscribers.export.submit'))
                ->rateLimit(5)
                ->action(fn (): StreamedResponse => ConfirmedSubscribersExport::download(self::actor())),
        ];
    }

    private static function actor(): ?User
    {
        $user = Filament::auth()->user();

        return $user instanceof User ? $user : null;
    }
}

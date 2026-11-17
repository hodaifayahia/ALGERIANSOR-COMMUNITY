<?php

namespace App\Filament\Admin\Resources\Newsletter\Pages;

use App\Filament\Admin\Resources\Newsletter\NewsletterIssueResource;
use App\Models\NewsletterIssue;
use App\Support\News\NewsException;
use App\Support\Newsletter\NewsletterSender;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * The send page of an issue (Phase 8 contract §8.2, ADR P8-G): the send log, "send a test to me" and "send now" (a
 * confirmation stating how many confirmed subscribers of the issue's language will receive it). Both are draft-only
 * (NewsletterIssuePolicy::sendTest / send; sending also needs the `newsletter` module on).
 */
class ViewNewsletterIssue extends ViewRecord
{
    protected static string $resource = NewsletterIssueResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label(__('newsletter.actions.send_test'))
                ->icon(Heroicon::OutlinedBeaker)
                ->color('gray')
                ->authorize('sendTest')
                ->action(function (NewsletterIssue $record): void {
                    $actor = CreateNewsletterIssue::actor();
                    app(NewsletterSender::class)->sendTest($actor, $record);

                    Notification::make()->success()->title(__('newsletter.actions.send_test_done', ['email' => $actor->email]))->send();
                }),
            Action::make('sendNow')
                ->label(__('newsletter.actions.send_now'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->authorize('send')
                ->requiresConfirmation()
                ->modalHeading(__('newsletter.actions.send_now_heading'))
                ->modalDescription(fn (NewsletterIssue $record): string => __('newsletter.actions.send_now_confirm', [
                    'count' => app(NewsletterSender::class)->recipientCount($record),
                    'locale' => $record->locale->getLabel(),
                ]))
                ->action(function (NewsletterIssue $record, Action $action): void {
                    try {
                        app(NewsletterSender::class)->send(CreateNewsletterIssue::actor(), $record);
                    } catch (NewsException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                        $action->halt();
                    }

                    $record->refresh();
                    Notification::make()->success()->title(__('newsletter.actions.send_started', ['count' => $record->recipients_count]))->send();
                }),
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}

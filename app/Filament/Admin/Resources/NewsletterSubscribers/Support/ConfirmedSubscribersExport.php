<?php

namespace App\Filament\Admin\Resources\NewsletterSubscribers\Support;

use App\Models\NewsletterSubscriber;
use App\Models\User;
use League\Csv\Bom;
use League\Csv\EscapeFormula;
use League\Csv\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV export of the confirmed newsletter subscribers (Phase 3 contract §8.2): columns email, locale, confirmed_at,
 * consent_version and unsubscribe_url, the subscriber's own signed one-click unsubscribe link (no expiry), so a
 * newsletter sent from this file with any mailing tool can keep the privacy notice's promise that every e-mail
 * carries one (added at the Phase 3 gate). UTF-8 with a byte order mark (spreadsheets then read Arabic correctly);
 * every cell starting with `=`, `+`, `-`, `@`, a tab or a carriage return is neutralised by league/csv's
 * EscapeFormula (an RFC 5322 local part may start with `=`). The file is streamed and never written to disk; one
 * activity entry records the export (log `newsletter`, event `exported`, the count only, never the addresses;
 * institution-less, P3-L).
 */
final class ConfirmedSubscribersExport
{
    public const string ACTIVITY_LOG = 'newsletter';

    public const string ACTIVITY_EVENT = 'exported';

    /**
     * @var list<string>
     */
    public const array COLUMNS = ['email', 'locale', 'confirmed_at', 'consent_version', 'unsubscribe_url'];

    /**
     * Rows read per query.
     */
    public const int CHUNK_SIZE = 500;

    /**
     * The CSV document of the confirmed subscribers, oldest confirmation first. Rows are read by pages of the
     * explicit order (`lazy()`), not after the last id (`lazyById()` would keep `confirmed_at` as the main order and
     * skip or repeat rows whose ids do not follow their confirmation dates).
     *
     * @param  positive-int  $chunkSize
     */
    public static function csv(int $chunkSize = self::CHUNK_SIZE): string
    {
        $writer = Writer::createFromString();
        $writer->setOutputBOM(Bom::Utf8);
        $writer->addFormatter(new EscapeFormula);
        $writer->insertOne(self::COLUMNS);

        NewsletterSubscriber::query()
            ->confirmed()
            ->orderBy('confirmed_at')
            ->orderBy('id')
            ->lazy($chunkSize)
            ->each(function (NewsletterSubscriber $subscriber) use ($writer): void {
                $writer->insertOne([
                    $subscriber->email,
                    $subscriber->locale->value,
                    $subscriber->confirmed_at?->toIso8601String() ?? '',
                    $subscriber->consent_version,
                    $subscriber->unsubscribeUrl(),
                ]);
            });

        return $writer->toString();
    }

    public static function count(): int
    {
        return NewsletterSubscriber::query()->confirmed()->count();
    }

    public static function filename(): string
    {
        return __('engagement.admin.newsletter_subscribers.export.filename').'-'.now()->format('Y-m-d').'.csv';
    }

    /**
     * The streamed download, after the activity entry is written.
     */
    public static function download(?User $actor): StreamedResponse
    {
        $csv = self::csv();

        activity(self::ACTIVITY_LOG)
            ->causedBy($actor)
            ->event(self::ACTIVITY_EVENT)
            ->withProperties(['count' => self::count()])
            ->log(self::ACTIVITY_EVENT);

        return response()->streamDownload(
            function () use ($csv): void {
                echo $csv;
            },
            self::filename(),
            ['Content-Type' => 'text/csv; charset=UTF-8'],
        );
    }
}

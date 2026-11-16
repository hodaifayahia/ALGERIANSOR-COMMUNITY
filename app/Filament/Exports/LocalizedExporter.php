<?php

namespace App\Filament\Exports;

use App\Enums\Locale;
use Closure;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Model;

/**
 * Base class of the ASR exporters. Exports run in queued jobs, where the request locale is gone, so the
 * export action passes the locale of the member who started it (`exportOptions()`) and every row, as well
 * as the completion notification, is rendered in that locale (enum labels, translated names, yes/no).
 * Column labels come from the export form, which is filled in that same locale.
 */
abstract class LocalizedExporter extends Exporter
{
    public const string LOCALE_OPTION = 'locale';

    /**
     * Options for `ExportAction::options()` / `ExportBulkAction::options()`.
     *
     * @return array<string, string>
     */
    public static function exportOptions(): array
    {
        return [self::LOCALE_OPTION => app()->getLocale()];
    }

    /**
     * The export locale stored in the options, or the current locale when it is missing or unsupported.
     *
     * @param  array<string, mixed>  $options
     */
    public static function localeFromOptions(array $options): string
    {
        $locale = $options[self::LOCALE_OPTION] ?? null;

        return is_string($locale) && Locale::tryFrom($locale) !== null ? $locale : app()->getLocale();
    }

    /**
     * Translated, plural name of what is exported (e.g. "users"), in the current locale.
     */
    abstract protected static function exportedRecordsLabel(): string;

    /**
     * @return array<mixed>
     */
    public function __invoke(Model $record): array
    {
        return static::inLocale(static::localeFromOptions($this->options), fn (): array => parent::__invoke($record));
    }

    public static function getCompletedNotificationTitle(Export $export): string
    {
        return static::inLocale(static::localeFromOptions($export->getOptions()), fn (): string => __('admin.exports.completed_title'));
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return static::inLocale(static::localeFromOptions($export->getOptions()), function () use ($export): string {
            $body = __('admin.exports.completed_body', [
                'label' => static::exportedRecordsLabel(),
                'count' => $export->successful_rows,
            ]);

            $failedRows = $export->getFailedRowsCount();

            if ($failedRows > 0) {
                $body .= ' '.__('admin.exports.failed_rows', ['count' => $failedRows]);
            }

            return $body;
        });
    }

    /**
     * Run the callback with the application locale switched to the export locale.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $callback
     * @return TReturn
     */
    protected static function inLocale(string $locale, Closure $callback): mixed
    {
        $original = app()->getLocale();

        if ($original === $locale) {
            return $callback();
        }

        app()->setLocale($locale);

        try {
            return $callback();
        } finally {
            app()->setLocale($original);
        }
    }

    /**
     * Yes/no in the current locale (rows are rendered inside the export locale).
     */
    protected static function yesNo(bool $value): string
    {
        return $value ? __('admin.common.yes') : __('admin.common.no');
    }
}

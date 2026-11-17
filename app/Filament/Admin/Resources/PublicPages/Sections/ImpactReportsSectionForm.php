<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\Locale;
use App\Models\PageSection;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Utilities\Get;

/**
 * `impact_reports`: the annual reports (PDF, public files, up to `asr.uploads.report_max_kb` each). The title (three
 * languages) and year typed in "New report details" are stored on the files uploaded with this save (custom
 * properties `title` and `year`); those inputs are not saved in the section content.
 */
class ImpactReportsSectionForm extends SectionForm
{
    public const string COLLECTION = 'reports';

    public static function components(): array
    {
        $inputs = [];

        foreach (Locale::cases() as $locale) {
            $inputs[] = TextInput::make("content.upload.title.{$locale->value}")
                ->label(__('pages.section_forms.fields.report_title_in', ['locale' => $locale->getLabel()]))
                ->maxLength(160)
                ->dehydrated(false)
                ->extraInputAttributes(['dir' => $locale->direction(), 'lang' => $locale->value]);
        }

        $inputs[] = TextInput::make('content.upload.year')
            ->label(__('pages.section_forms.fields.report_year'))
            ->integer()
            ->minValue(2000)
            ->maxValue((int) date('Y') + 1)
            ->dehydrated(false);

        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Fieldset::make(__('pages.section_forms.fields.new_report'))
                ->key('new-report', isInheritable: false)
                ->columns(['default' => 1, 'lg' => 2])
                ->schema($inputs),
            self::orderedFiles(self::media(self::COLLECTION, PageSection::REPORT_MIME_TYPES, (int) config('asr.uploads.report_max_kb', 20480), multiple: true))
                ->helperText(__('pages.section_forms.hints.reports'))
                ->downloadable()
                ->customProperties(fn (Get $get): array => [
                    'title' => self::translations($get('content.upload.title')),
                    'year' => is_numeric($get('content.upload.year')) ? (int) $get('content.upload.year') : null,
                ]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function translations(mixed $value): array
    {
        $translations = [];

        foreach (is_array($value) ? $value : [] as $locale => $text) {
            if (is_string($locale) && Locale::tryFrom($locale) !== null && is_string($text) && trim($text) !== '') {
                $translations[$locale] = trim($text);
            }
        }

        return $translations;
    }
}

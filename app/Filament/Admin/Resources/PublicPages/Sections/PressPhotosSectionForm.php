<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;

/**
 * `press_photos`: team photos cleared for press use (raster images only, never SVG; originals private, public files
 * are re-encoded without EXIF). The credit typed before uploading is stored on the files uploaded with this save
 * (custom property `credit`), not in the section content. Upload only photos the people shown agreed to publish.
 */
class PressPhotosSectionForm extends SectionForm
{
    public const string COLLECTION = 'photos';

    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            TextInput::make('content.upload.credit')
                ->label(__('pages.section_forms.fields.photo_credit'))
                ->maxLength(120)
                ->dehydrated(false),
            self::orderedFiles(self::image(self::COLLECTION, (int) config('asr.uploads.photo_max_kb', 3072), multiple: true))
                ->helperText(__('pages.section_forms.hints.press_photos'))
                ->customProperties(fn (Get $get): array => array_filter([
                    'credit' => is_string($get('content.upload.credit')) && trim($get('content.upload.credit')) !== ''
                        ? trim($get('content.upload.credit'))
                        : null,
                ])),
        ];
    }
}

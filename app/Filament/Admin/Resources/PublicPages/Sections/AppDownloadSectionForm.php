<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Text;

/**
 * `app_download`: no own content; the card shows the current published release (Website → App releases) and the
 * Google Play link of the public site settings.
 */
class AppDownloadSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('pages.sections.fields.eyebrow'), 120, required: false),
            Text::make(__('pages.section_forms.notes.app_releases')),
        ];
    }
}

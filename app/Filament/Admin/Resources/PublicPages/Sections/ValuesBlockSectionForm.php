<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use Filament\Schemas\Components\Section;

/**
 * Admin form of the values block (contract §3.2 `values_block`): its texts come from the approved, source-checked
 * values file (database/data/values.json) and are not editable; only the eyebrow (and the generic heading) are.
 */
class ValuesBlockSectionForm extends SectionForm
{
    public static function components(): array
    {
        return [
            Section::make()
                ->description(__('sections.values_block.help'))
                ->schema([
                    self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
                ]),
        ];
    }
}

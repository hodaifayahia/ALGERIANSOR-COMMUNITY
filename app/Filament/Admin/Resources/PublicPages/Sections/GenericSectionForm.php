<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\SectionEmptyBehaviour;
use App\Models\PageSection;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Validation\Rules\Unique;

/**
 * Fields every section has (contract §9.3): heading, intro, SEO summary (≤ 160 characters per locale), anchor (a slug,
 * unique on its page) and the empty-state behaviour. Also the form of every type whose owner has not added one.
 */
class GenericSectionForm extends SectionForm
{
    public const int SEO_SUMMARY_MAX = 160;

    public static function components(): array
    {
        $emptyBehaviours = [];

        foreach (SectionEmptyBehaviour::cases() as $behaviour) {
            $emptyBehaviours[$behaviour->value] = (string) $behaviour->getLabel();
        }

        return [
            self::translatable('heading', __('website.fields.heading'), 160, required: false),
            self::translatable('intro', __('website.fields.intro'), 600, multiline: true, required: false),
            self::translatable('seo_summary', __('website.fields.seo_summary'), self::SEO_SUMMARY_MAX, multiline: true, required: false),
            TextInput::make('anchor')
                ->label(__('website.fields.anchor'))
                ->helperText(__('website.hints.anchor'))
                ->required()
                ->maxLength(60)
                ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                ->unique(
                    table: PageSection::class,
                    column: 'anchor',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule, ?PageSection $record, mixed $livewire): Unique => $rule->where(
                        'public_page_id',
                        $record !== null ? $record->public_page_id : self::ownerPageId($livewire),
                    ),
                ),
            Select::make('empty_behaviour')
                ->label(__('website.fields.empty_behaviour'))
                ->options($emptyBehaviours)
                ->in(array_keys($emptyBehaviours))
                ->required()
                ->native(false),
        ];
    }

    /**
     * The page of a section being created from the sections relation manager (its owner record).
     */
    protected static function ownerPageId(mixed $livewire): ?int
    {
        if (is_object($livewire) && method_exists($livewire, 'getOwnerRecord')) {
            $owner = $livewire->getOwnerRecord();

            return is_object($owner) && isset($owner->id) ? (int) $owner->id : null;
        }

        return null;
    }
}

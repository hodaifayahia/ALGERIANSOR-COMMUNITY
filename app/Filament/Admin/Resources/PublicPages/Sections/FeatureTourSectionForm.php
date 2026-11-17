<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Enums\Locale;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;

/**
 * Admin form of the platform tour (contract §3.2 `feature_tour`): the tabs (identifier, related module, icon, link,
 * label, title, bullet points) and, per page, the tabs shown (`options.tab_keys`, empty = all).
 */
class FeatureTourSectionForm extends SectionForm
{
    /**
     * Modules a tab or a pillar may depend on (FeatureSettings keys, plus the academy of Phase 11).
     *
     * @var list<string>
     */
    public const array MODULES = [
        'community', 'events', 'initiatives', 'projects', 'incubator', 'talents', 'academy', 'messaging',
        'gamification', 'partners', 'news', 'agreements', 'announcements',
    ];

    public static function components(): array
    {
        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            self::translatable('content.tablist_label', __('sections.feature_tour.tablist_label'), 120, required: false),
            self::items('content.tabs', __('sections.feature_tour.tabs'), [
                self::key(),
                self::module('feature_flag'),
                self::icon('icon'),
                self::href('href', __('sections.feature_tour.href')),
                self::translatable('label', __('sections.common.label'), 60),
                self::translatable('title', __('sections.common.title'), 160, required: false),
                self::bullets('bullets', __('sections.feature_tour.bullets')),
            ], max: 12),
            TagsInput::make('options.tab_keys')
                ->label(__('sections.feature_tour.tab_keys'))
                ->helperText(__('sections.feature_tour.tab_keys_help'))
                ->nestedRecursiveRules(['string', 'max:40', 'regex:/^[a-z0-9_]+$/']),
        ];
    }

    /**
     * The identifier of a list item (`key`), used for anchors, images and tab selection.
     */
    public static function key(): TextInput
    {
        return TextInput::make('key')
            ->label(__('sections.common.key'))
            ->helperText(__('sections.common.key_help'))
            ->required()
            ->maxLength(40)
            ->regex('/^[a-z0-9_]+$/');
    }

    /**
     * The module an item depends on (empty = always available).
     */
    public static function module(string $path): Select
    {
        $options = [];

        foreach (self::MODULES as $module) {
            $options[$module] = __('sections.modules.'.$module);
        }

        return Select::make($path)
            ->label(__('sections.common.feature_flag'))
            ->helperText(__('sections.common.feature_flag_help'))
            ->options($options)
            ->in(self::MODULES)
            ->native(false);
    }

    /**
     * A list of translatable lines stored as `{ar, fr, en}` items (the shape of the content files).
     */
    public static function bullets(string $path, string $label): Repeater
    {
        $inputs = [];

        foreach (Locale::cases() as $locale) {
            $inputs[] = TextInput::make($locale->value)
                ->label($locale->getLabel())
                ->required($locale === Locale::Ar)
                ->maxLength(255)
                ->extraInputAttributes(['dir' => $locale->direction(), 'lang' => $locale->value]);
        }

        return Repeater::make($path)
            ->label($label)
            ->schema($inputs)
            ->columns(['default' => 1, 'lg' => 3])
            ->maxItems(6)
            ->reorderable()
            ->reorderableWithButtons()
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => is_string($state['ar'] ?? null) ? $state['ar'] : null);
    }
}

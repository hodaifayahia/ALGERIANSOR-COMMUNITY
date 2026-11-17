<?php

namespace App\Filament\Admin\Resources\PublicPages\Sections;

use App\Models\PageSection;
use App\Support\PublicSite\Sections\Presenters\HeroPresenter;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;

/**
 * Admin form of the home page headline (contract §3.2 `hero`): the two headline variants of the A/B test, the
 * promise and button labels, the counters and phone screens, and the cover image, background video, captions and
 * field photos (media collections of the section; images are raster only and re-encoded, §9.3).
 */
class HeroSectionForm extends SectionForm
{
    public static function components(): array
    {
        $screens = [];

        foreach (HeroPresenter::SCREENS as $screen) {
            $screens[$screen] = __('sections.screens.'.$screen);
        }

        return [
            self::translatable('content.eyebrow', __('sections.common.eyebrow'), 120, required: false),
            Section::make(__('sections.hero.variants'))
                ->description(__('sections.hero.variants_help'))
                ->schema([
                    self::variant('a'),
                    self::variant('b'),
                ]),
            self::translatable('content.promise', __('sections.hero.promise'), 300, multiline: true, required: false),
            self::translatable('content.primary_cta_signed_in', __('sections.hero.primary_cta_signed_in'), 60),
            self::translatable('content.secondary_cta', __('sections.hero.secondary_cta'), 60),
            self::translatable('content.secondary_cta_prerelease', __('sections.hero.secondary_cta_prerelease'), 60),
            Toggle::make('options.show_counters')
                ->label(__('sections.hero.show_counters'))
                ->default(true),
            self::metrics('options.counter_metrics')
                ->label(__('sections.hero.counter_metrics'))
                ->maxItems(4),
            CheckboxList::make('options.mockup_screens')
                ->label(__('sections.hero.mockup_screens'))
                ->options($screens)
                ->maxItems(3)
                ->columns(2),
            Section::make(__('sections.hero.media'))
                ->description(__('sections.hero.media_help'))
                ->schema([
                    self::image('poster', (int) config('asr.uploads.site_image_max_kb', 5120)),
                    self::media('video', PageSection::VIDEO_MIME_TYPES, (int) config('asr.uploads.hero_video_max_kb', 15360)),
                    self::translatable('content.video_label', __('sections.hero.video_label'), 200, required: false),
                    self::media('captions', PageSection::CAPTION_MIME_TYPES, 512),
                    self::image('images', (int) config('asr.uploads.photo_max_kb', 3072), multiple: true)
                        ->maxFiles(PageSection::MAX_HERO_IMAGES),
                    self::translatable('content.images_alt', __('sections.hero.images_alt'), 200, required: false),
                ]),
        ];
    }

    /**
     * Headline, explanation and join button of one variant (`content.variants.<a|b>.*`); variant B falls back to A.
     */
    protected static function variant(string $variant): Fieldset
    {
        return Fieldset::make(__('sections.hero.variant_'.$variant))
            ->key("hero-variant-{$variant}", isInheritable: false)
            ->columns(1)
            ->schema([
                self::translatable("content.variants.{$variant}.headline", __('sections.hero.headline'), 160, required: $variant === 'a'),
                self::translatable("content.variants.{$variant}.explanation", __('sections.hero.explanation'), 300, multiline: true, required: false),
                self::translatable("content.variants.{$variant}.primary_cta", __('sections.hero.primary_cta'), 60, required: $variant === 'a'),
            ]);
    }
}

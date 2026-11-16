<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Settings\HomepageSettings;
use BackedEnum;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Copy of the public homepage hero (title, subtitle and the two call-to-action labels in three languages)
 * and the optional blocks: the values block (Qur'anic verse and hadith) and the live counters.
 */
class ManageHomepageSettings extends AsrSettingsPage
{
    protected static string $settings = HomepageSettings::class;

    protected static ?string $slug = 'settings/homepage';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 30;

    protected static function pageKey(): string
    {
        return 'homepage';
    }

    protected static function translatableProperties(): array
    {
        return ['hero_title', 'hero_subtitle', 'hero_primary_cta', 'hero_secondary_cta'];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('settings.homepage.sections.hero.heading'))
                ->description(__('settings.homepage.sections.hero.description'))
                ->icon(Heroicon::OutlinedMegaphone)
                ->key('hero', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    $this->translatableFieldset('hero_title', __('settings.homepage.fields.hero_title'), 120),
                    $this->translatableFieldset('hero_subtitle', __('settings.homepage.fields.hero_subtitle'), 300, isMultiline: true),
                    $this->translatableFieldset('hero_primary_cta', __('settings.homepage.fields.hero_primary_cta'), 40),
                    $this->translatableFieldset('hero_secondary_cta', __('settings.homepage.fields.hero_secondary_cta'), 40),
                ]),

            Section::make(__('settings.homepage.sections.blocks.heading'))
                ->description(__('settings.homepage.sections.blocks.description'))
                ->icon(Heroicon::OutlinedSquares2x2)
                ->key('blocks', isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    Toggle::make('show_values_block')
                        ->label(__('settings.homepage.fields.show_values_block'))
                        ->helperText(__('settings.homepage.helpers.show_values_block')),
                    Toggle::make('show_live_counters')
                        ->label(__('settings.homepage.fields.show_live_counters'))
                        ->helperText(__('settings.homepage.helpers.show_live_counters')),
                ]),
        ]);
    }
}

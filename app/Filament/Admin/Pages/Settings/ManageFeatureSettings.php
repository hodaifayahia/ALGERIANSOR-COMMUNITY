<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Settings\FeatureSettings;
use BackedEnum;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Module toggles of FeatureSettings, grouped by programme area. Every module of FeatureSettings::FEATURES
 * appears exactly once in AREAS; a module that is off is hidden by that module once it exists.
 */
class ManageFeatureSettings extends AsrSettingsPage
{
    /**
     * Modules (FeatureSettings properties) per area, in display order.
     *
     * @var array<string, list<string>>
     */
    public const array AREAS = [
        'community' => ['community', 'messaging', 'announcements', 'web_push'],
        'activities' => ['events', 'initiatives', 'projects', 'incubator'],
        'outreach' => ['agreements', 'partners', 'news', 'newsletter'],
        'recognition' => ['talents', 'gamification'],
    ];

    /**
     * @var array<string, Heroicon>
     */
    protected const array AREA_ICONS = [
        'community' => Heroicon::OutlinedChatBubbleLeftRight,
        'activities' => Heroicon::OutlinedCalendarDays,
        'outreach' => Heroicon::OutlinedNewspaper,
        'recognition' => Heroicon::OutlinedTrophy,
    ];

    protected static string $settings = FeatureSettings::class;

    protected static ?string $slug = 'settings/features';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static ?int $navigationSort = 50;

    protected static function pageKey(): string
    {
        return 'features';
    }

    public function form(Schema $schema): Schema
    {
        $sections = [];

        foreach (self::AREAS as $area => $modules) {
            $sections[] = Section::make(__("settings.features.areas.{$area}.heading"))
                ->description(__("settings.features.areas.{$area}.description"))
                ->icon(self::AREA_ICONS[$area])
                ->key("area-{$area}", isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'lg' => 2])
                ->schema(array_map(
                    static fn (string $module): Toggle => Toggle::make($module)
                        ->label(__("settings.features.modules.{$module}.label"))
                        ->helperText(__("settings.features.modules.{$module}.description")),
                    $modules,
                ));
        }

        return $schema->components($sections);
    }
}

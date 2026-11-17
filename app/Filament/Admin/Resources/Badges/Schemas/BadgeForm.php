<?php

namespace App\Filament\Admin\Resources\Badges\Schemas;

use App\Enums\BadgeMetric;
use App\Filament\Admin\Resources\Support\Translations;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * The badge form (Phase 8 contract §8.2, ADR P8-I): fixed key, name and description per language (Arabic required),
 * an outlined Heroicon, a colour, the order and the active flag; the rule (metric + threshold, both or neither).
 */
class BadgeForm
{
    public const array COLORS = ['primary', 'success', 'warning', 'danger', 'info', 'gray'];

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('recognition.badges.sections.details'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextInput::make('key')
                            ->label(__('models.attributes.key'))
                            ->helperText(__('recognition.badges.key_help'))
                            ->required()
                            ->maxLength(60)
                            ->regex('/^[a-z0-9_]+$/')
                            ->unique(ignoreRecord: true)
                            ->extraInputAttributes(['dir' => 'ltr']),
                        Select::make('icon')
                            ->label(__('models.attributes.icon'))
                            ->options(self::iconOptions())
                            ->in(array_keys(self::iconOptions()))
                            ->searchable()
                            ->required()
                            ->default(Heroicon::OutlinedTrophy->name),
                        Select::make('color')
                            ->label(__('models.attributes.color'))
                            ->options(self::colorOptions())
                            ->in(self::COLORS)
                            ->required()
                            ->default('primary')
                            ->native(false),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label(__('models.attributes.is_active'))
                            ->default(true),
                    ]),
                Section::make(__('recognition.badges.sections.texts'))
                    ->description(__('site-content.common.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('name')
                                ->label(__('admin.fields.name'))
                                ->required($isRequired)
                                ->maxLength(80),
                            Textarea::make('description')
                                ->label(__('models.attributes.description'))
                                ->rows(2)
                                ->maxLength(300),
                        ]),
                    ]),
                Section::make(__('recognition.badges.sections.rule'))
                    ->description(__('recognition.badges.rule_help'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        Select::make('metric')
                            ->label(__('models.attributes.metric'))
                            ->options(BadgeMetric::class)
                            ->enum(BadgeMetric::class)
                            ->requiredWith('threshold')
                            ->native(false),
                        TextInput::make('threshold')
                            ->label(__('models.attributes.threshold'))
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100000)
                            ->requiredWith('metric'),
                    ]),
            ]);
    }

    /**
     * The outlined Heroicons, keyed by case name (stored in `badges.icon`).
     *
     * @return array<string, string>
     */
    public static function iconOptions(): array
    {
        $options = [];

        foreach (Heroicon::cases() as $case) {
            if (str_starts_with($case->name, 'Outlined')) {
                $options[$case->name] = substr($case->name, strlen('Outlined'));
            }
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    public static function colorOptions(): array
    {
        return collect(self::COLORS)
            ->mapWithKeys(fn (string $color): array => [$color => __('recognition.badges.colors.'.$color)])
            ->all();
    }
}

<?php

namespace App\Filament\Admin\Resources\Causes\Schemas;

use App\Filament\Admin\Resources\Support\Translations;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Cause form: SDG number, colour, icon (a Heroicon case name), order and activation, then the names
 * and description in Arabic (required), French and English. The slug is generated from the English name.
 */
class CauseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('admin.causes.sections.details'))
                    ->icon(Heroicon::OutlinedHeart)
                    ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                    ->schema([
                        TextInput::make('sdg_number')
                            ->label(__('models.attributes.sdg_number'))
                            ->integer()
                            ->minValue(1)
                            ->maxValue(17)
                            ->unique(ignoreRecord: true)
                            ->helperText(__('admin.causes.fields.sdg_number_help')),
                        ColorPicker::make('color')
                            ->label(__('models.attributes.color'))
                            ->hex()
                            ->regex('/^#[0-9A-Fa-f]{6}$/')
                            ->default('#0E7C86')
                            ->required(),
                        Select::make('icon')
                            ->label(__('models.attributes.icon'))
                            ->options(fn (): array => static::iconOptions())
                            ->searchable()
                            ->live()
                            ->prefixIcon(fn (?string $state): ?Heroicon => static::heroicon($state))
                            ->helperText(__('admin.causes.fields.icon_help')),
                        TextInput::make('sort_order')
                            ->label(__('models.attributes.sort_order'))
                            ->integer()
                            ->minValue(0)
                            ->maxValue(65535)
                            ->default(0)
                            ->required(),
                        Toggle::make('is_active')
                            ->label(__('models.attributes.is_active'))
                            ->helperText(__('admin.causes.fields.is_active_help'))
                            ->default(true)
                            ->inline(false),
                    ]),
                Section::make(__('admin.causes.sections.translations'))
                    ->description(__('admin.fields.translations_help'))
                    ->icon(Heroicon::OutlinedLanguage)
                    ->schema([
                        Translations::form(fn (string $locale, bool $isRequired): array => [
                            TextInput::make('name')
                                ->label(__('admin.fields.name'))
                                ->required($isRequired)
                                ->maxLength(255),
                            TextInput::make('short_name')
                                ->label(__('models.attributes.short_name'))
                                ->maxLength(120),
                            Textarea::make('description')
                                ->label(__('models.attributes.description'))
                                ->rows(3)
                                ->maxLength(2000),
                        ]),
                    ]),
            ]);
    }

    /**
     * Outlined Heroicons, keyed by enum case name (the value stored in `causes.icon`). The labels are the
     * icon identifiers; the selected icon is previewed next to the field.
     *
     * @return array<string, string>
     */
    public static function iconOptions(): array
    {
        $options = [];

        foreach (Heroicon::cases() as $icon) {
            if (str_starts_with($icon->name, 'Outlined')) {
                $options[$icon->name] = Str::headline(Str::after($icon->name, 'Outlined'));
            }
        }

        return $options;
    }

    public static function heroicon(?string $name): ?Heroicon
    {
        if (blank($name) || ! str_starts_with($name, 'Outlined')) {
            return null;
        }

        foreach (Heroicon::cases() as $icon) {
            if ($icon->name === $name) {
                return $icon;
            }
        }

        return null;
    }
}

<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Filament\Admin\Pages\Settings\Support\BrandPalettePreview;
use App\Settings\BrandingSettings;
use App\Support\Brand\Palette;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * The three brand colours. Each colour is the anchor shade of its 50–950 scale (primary 600, secondary 700,
 * accent 500). Live, before saving, the page previews the scale the theme will derive and the exact WCAG
 * contrast of the text the theme writes on the colour: white on primary and secondary, dark ink on accent,
 * the pairs checked in docs/architecture/phase-1-contract.md §6. Colours are stored as uppercase `#RRGGBB`.
 *
 * Saving (or resetting) the branding settings forgets the cached brand palette, see SettingsServiceProvider.
 */
class ManageBrandingSettings extends AsrSettingsPage
{
    /**
     * BrandingSettings property => brand colour of App\Support\Brand\Palette.
     *
     * @var array<string, string>
     */
    public const array BRAND_COLORS = [
        'primary_color' => 'primary',
        'secondary_color' => 'secondary',
        'accent_color' => 'accent',
    ];

    /**
     * Tone of the text written on each colour (contract §6: "use dark text on accent-400/500").
     *
     * @var array<string, string>
     */
    public const array TEXT_TONES = [
        'primary_color' => 'white',
        'secondary_color' => 'white',
        'accent_color' => 'dark',
    ];

    public const string HEX_PATTERN = '/^#[0-9A-Fa-f]{6}$/';

    protected static string $settings = BrandingSettings::class;

    protected static ?string $slug = 'settings/branding';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?int $navigationSort = 20;

    protected static function pageKey(): string
    {
        return 'branding';
    }

    public function form(Schema $schema): Schema
    {
        $pickers = [];

        foreach (array_keys(self::BRAND_COLORS) as $property) {
            $pickers[] = $this->colorPicker($property);
        }

        return $schema->components([
            Section::make(__('settings.branding.sections.colors.heading'))
                ->description(__('settings.branding.sections.colors.description'))
                ->icon(Heroicon::OutlinedSwatch)
                ->key('colors', isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 3])
                ->schema($pickers),

            Section::make(__('settings.branding.sections.preview.heading'))
                ->description(__('settings.branding.sections.preview.description'))
                ->icon(Heroicon::OutlinedEye)
                ->key('preview', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    View::make('filament.settings.branding-preview')
                        ->key('branding-preview')
                        ->viewData(fn (Get $get): array => [
                            'palettes' => $this->previewPalettes($get),
                        ]),
                ]),
        ]);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('resetToDefaults')
                ->label(__('settings.branding.actions.reset.label'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->requiresConfirmation()
                ->modalHeading(__('settings.branding.actions.reset.modal_heading'))
                ->modalDescription(__('settings.branding.actions.reset.modal_description'))
                ->modalSubmitActionLabel(__('settings.branding.actions.reset.submit'))
                ->visible(fn (): bool => $this->canEdit())
                ->action(fn () => $this->resetToDefaults()),
        ];
    }

    /**
     * Saves the brand anchors of BrandingSettings::defaults() and reloads the form.
     */
    protected function resetToDefaults(): void
    {
        if (! $this->canEdit()) {
            return;
        }

        $this->wrapInDatabaseTransaction(function (): void {
            $settings = app(BrandingSettings::class);
            $settings->fill(BrandingSettings::defaults());
            $settings->save();
        });

        $this->fillForm();
        $this->rememberData();

        Notification::make()
            ->success()
            ->title(__('settings.branding.notifications.reset'))
            ->send();
    }

    protected function colorPicker(string $property): ColorPicker
    {
        return ColorPicker::make($property)
            ->label(__("settings.branding.fields.{$property}.label"))
            ->helperText(__("settings.branding.fields.{$property}.helper"))
            ->hex()
            ->required()
            ->regex(self::HEX_PATTERN)
            ->validationMessages(['regex' => __('settings.branding.validation.hex')])
            ->live(debounce: 400)
            ->dehydrateStateUsing(static fn (mixed $state): mixed => is_string($state) ? (BrandPalettePreview::normalizeHex($state) ?? $state) : $state);
    }

    /**
     * The text colour of a tone: white, or ink-900 of the brand palette.
     */
    protected static function textColor(string $tone): string
    {
        return $tone === 'dark' ? Palette::hex('ink', 900) : '#FFFFFF';
    }

    /**
     * Preview data of each colour: the scale the theme derives and the contrast of its text tone on the colour
     * itself (its anchor shade). An invalid colour gets neither (the view asks for a valid colour instead).
     *
     * @return list<array{key: string, label: string, hex: string|null, anchor: int, shades: array<int, string>, tone: string, textColor: string, ratio: string|null, level: string|null}>
     */
    protected function previewPalettes(Get $get): array
    {
        $palettes = [];

        foreach (self::BRAND_COLORS as $property => $brandColor) {
            $state = $get($property);
            $hex = BrandPalettePreview::normalizeHex(is_string($state) ? $state : null);
            $tone = self::TEXT_TONES[$property];
            $textColor = static::textColor($tone);
            $ratio = $hex === null ? null : BrandPalettePreview::contrastRatio($textColor, $hex);

            $palettes[] = [
                'key' => $brandColor,
                'label' => __("settings.branding.fields.{$property}.label"),
                'hex' => $hex,
                'anchor' => BrandPalettePreview::anchorStep($brandColor),
                'shades' => $hex === null ? [] : BrandPalettePreview::scale($brandColor, $hex),
                'tone' => $tone,
                'textColor' => $textColor,
                'ratio' => $ratio === null ? null : BrandPalettePreview::formatRatio($ratio),
                'level' => $ratio === null ? null : BrandPalettePreview::contrastLevel($ratio),
            ];
        }

        return $palettes;
    }
}
